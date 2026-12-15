<?php
/**
 * Persistent retry and quota state for v3 geolocation.
 *
 * @package cf-geoplugin
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Coordinates geolocation request retries across site processes.
 */
final class CFGP_API_State {

	const OPTION = 'cfgp-geolocation-state';

	/**
	 * Read the retry state for the current entitlement.
	 *
	 * @param string $scope Entitlement and configuration hash.
	 * @param bool   $fresh Whether to bypass the option cache.
	 * @return array
	 */
	public static function read( $scope, $fresh = false ) {
		if ( $fresh ) {
			global $wpdb;
			// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching -- Recheck state after acquiring the cross-request probe lock.
			$stored = maybe_unserialize( $wpdb->get_var( $wpdb->prepare( "SELECT option_value FROM {$wpdb->options} WHERE option_name = %s", self::OPTION ) ) );
		} else {
			$stored = get_option( self::OPTION );
		}

		return is_array( $stored ) && ( $stored['scope'] ?? '' ) === $scope ? $stored : array();
	}

	/**
	 * Acquire a nonblocking lock for a site and lookup scope.
	 *
	 * @param string $scope Type of operation or geolocation cache key.
	 * @return array|false
	 */
	public static function lock( $scope ) {
		global $wpdb;
		$name = 'cfgp:' . substr( hash( 'sha256', DB_NAME . '|' . $wpdb->options . '|' . $scope ), 0, 58 );
		$held = null;
		if ( ! defined( 'DB_ENGINE' ) || 'sqlite' !== DB_ENGINE ) {
			// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching -- MySQL connection locks coordinate across WordPress workers without cache writes.
			$held = $wpdb->get_var( $wpdb->prepare( 'SELECT GET_LOCK(%s, 0)', $name ) );
		}
		if ( null !== $held ) {
			return '1' === (string) $held ? array( 'name' => $name ) : false;
		}

		// Use a short database lease when the host does not offer MySQL advisory locks.
		$key   = 'cfgp-lock-' . substr( $name, 5 );
		$lease = ( time() + max( 120, 10 * (int) CFGP_Options::get( 'timeout', 5 ) ) ) . ':' . wp_generate_uuid4();
		// phpcs:disable WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching -- Atomic lease acquisition and compare-and-swap require the site's database.
		$inserted = $wpdb->query( $wpdb->prepare( "INSERT IGNORE INTO {$wpdb->options} (option_name, option_value, autoload) VALUES (%s, %s, 'no')", $key, $lease ) );
		if ( 0 === $inserted ) {
			$existing = $wpdb->get_var( $wpdb->prepare( "SELECT option_value FROM {$wpdb->options} WHERE option_name = %s", $key ) );
			if ( $existing && (int) $existing <= time() ) {
				$inserted = $wpdb->query( $wpdb->prepare( "UPDATE {$wpdb->options} SET option_value = %s WHERE option_name = %s AND option_value = %s", $lease, $key, $existing ) );
			}
		}
		// phpcs:enable WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching
		return 1 === $inserted ? array(
			'name'  => $key,
			'lease' => $lease,
		) : false;
	}

	/**
	 * Release an acquired connection lock or database lease.
	 *
	 * @param array|false $lock The result of lock().
	 */
	public static function unlock( $lock ) {
		if ( ! $lock ) {
			return;
		}

		global $wpdb;
		if ( isset( $lock['lease'] ) ) {
			// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching -- A stale worker cannot release a lease it no longer owns.
			$wpdb->query( $wpdb->prepare( "DELETE FROM {$wpdb->options} WHERE option_name = %s AND option_value = %s", $lock['name'], $lock['lease'] ) );
		} else {
			// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching -- Release the lock on the same connection.
			$wpdb->get_var( $wpdb->prepare( 'SELECT RELEASE_LOCK(%s)', $lock['name'] ) );
		}
	}

	/**
	 * Convert a Retry-After header to a Unix timestamp.
	 *
	 * @param string $header Retry-After response header.
	 * @param int    $now Current Unix timestamp.
	 * @return int
	 */
	public static function retry_at( $header, $now ) {
		if ( ! is_string( $header ) || strlen( $header ) > 64 || '' === $header ) {
			return 0;
		}

		if ( ctype_digit( $header ) ) {
			return $now + min( (int) $header, 7 * DAY_IN_SECONDS );
		}

		if ( ! preg_match( '/^[a-z]{3}, [0-9]{2} [a-z]{3} [0-9]{4} [0-9:]{8} GMT$/iD', $header ) ) {
			return 0;
		}

		return min( (int) strtotime( $header ), $now + 7 * DAY_IN_SECONDS );
	}

	/**
	 * Classify a lookup error for retry handling.
	 *
	 * @param int   $http HTTP response status.
	 * @param array $body Decoded lookup response.
	 * @return string
	 */
	public static function failure( $http, $body ) {
		$code   = $body['code'] ?? '';
		$status = (int) ( $body['status'] ?? 0 );
		if ( 'no_support' === $code ) {
			return 'version';
		}
		if ( 'limited' === $code || ( ! empty( $body['limited'] ) && ! empty( $body['error'] ) ) ) {
			return 'quota';
		}
		if ( 'invalid_installation' === $code || 'invalid_license_proof' === $code ) {
			return 'authentication';
		}
		if ( 429 === $http || 429 === $status ) {
			return 'rate';
		}
		if ( $http >= 500 || $status >= 500 || 408 === $http || 408 === $status || 'service_unavailable' === $code
			|| ( 'bad_request' === $code && 400 === $status && 200 === $http )
			|| ! $http || ( $http >= 300 && $http < 400 ) || ( $http >= 200 && $http < 300 && ! $body ) ) {
			return 'temporary';
		}
		return '';
	}

	/**
	 * Persist a retry deadline for subsequent WordPress requests.
	 *
	 * @param string $scope Entitlement and configuration hash.
	 * @param array  $previous Previously observed retry state.
	 * @param string $reason Classification of the response.
	 * @param array  $response Response metadata used to compute the deadline.
	 */
	public static function record( $scope, array $previous, $reason, array $response ) {
		$now     = time();
		$current = self::read( $scope, true );
		if ( ( $current['retry'] ?? 0 ) > $now && in_array( $current['reason'], array( 'quota', 'version' ), true )
			&& $current['reason'] !== $reason ) {
			return;
		}
		$attempt     = ( $previous['reason'] ?? '' ) === $reason ? min( 8, $previous['attempt'] + 1 ) : 1;
		$retry       = self::retry_at( $response['retry_after'], $now );
		$quota_reset = $response['quota_reset'];
		switch ( $reason ) {
			case 'quota':
				if ( ctype_digit( $quota_reset ) && strlen( $quota_reset ) <= 11 && (int) $quota_reset > $now ) {
					$retry = max( $retry, min( (int) $quota_reset, $now + DAY_IN_SECONDS * 2 ) );
					break;
				}
				$retry = max( $retry, $now + min( 30 * MINUTE_IN_SECONDS, 5 * MINUTE_IN_SECONDS * ( 2 ** ( $attempt - 1 ) ) ) );
				break;
			case 'version':
				$retry = max( $retry, $now + DAY_IN_SECONDS );
				break;
			case 'authentication':
				$retry = max( $retry, $now + HOUR_IN_SECONDS );
				break;
			default:
				$initial = 'rate' === $reason ? 30 : 10;
				$delay   = min( 15 * MINUTE_IN_SECONDS, $initial * ( 2 ** ( $attempt - 1 ) ) );
				$retry   = max( $retry, $now + $delay + random_int( 0, 5 ) );
				break;
		}

		$http_status = (int) ( $response['http'] ?? 0 );
		if ( $http_status < 400 || $http_status > 599 ) {
			$http_status = (int) ( $response['body']['status'] ?? 0 );
		}

		update_option(
			self::OPTION,
			array(
				'scope'   => $scope,
				'reason'  => $reason,
				'retry'   => $retry,
				'attempt' => $attempt,
				'http_status' => $http_status >= 400 && $http_status <= 599 ? $http_status : null,
			),
			false
		);
	}

	/**
	 * Remove resolved retry state after a successful probe.
	 *
	 * @param string $scope Entitlement and configuration hash.
	 */
	public static function clear( $scope ) {
		if ( self::read( $scope, true ) ) {
			delete_option( self::OPTION );
		}
	}
}
