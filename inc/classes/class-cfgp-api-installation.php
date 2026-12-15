<?php
/**
 * Site identity and optional API-issued credential.
 *
 * @package cf-geoplugin
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Stores a per-site identity and obtains an API credential.
 */
final class CFGP_API_Installation {

	const ID_OPTION   = 'cfgp-api-installation-id';
	const AUTH_OPTION = 'cfgp-api-installation-auth';
	const ENDPOINT    = 'https://api.wpgeocontroller.com/v3/';

	/**
	 * Read or create the site-specific public installation identifier.
	 *
	 * @return string|false
	 */
	private static function id() {
		$id = get_option( self::ID_OPTION );
		if ( ! $id ) {
			add_option( self::ID_OPTION, wp_generate_uuid4(), '', false );
			$id = get_option( self::ID_OPTION );
		}
		return $id;
	}

	/**
	 * Initialize the site identity during activation or upgrade.
	 */
	public static function initialize() {
		$lock = CFGP_API_State::lock( 'enrollment' );
		if ( $lock ) {
			try {
				self::id();
			} finally {
				CFGP_API_State::unlock( $lock );
			}
		}
	}

	/**
	 * Return the stored credential for this domain and endpoint.
	 *
	 * @param string $domain Configured site host.
	 * @param string $url Geolocation endpoint.
	 * @return string
	 */
	public static function token( $domain, $url ) {
		if ( self::ENDPOINT !== $url || ! self::enabled() ) {
			return '';
		}
		$auth = get_option( self::AUTH_OPTION );
		return ( $auth['domain'] ?? '' ) === $domain ? ( $auth['token'] ?? '' ) : '';
	}

	/**
	 * Redeem a first-party enrollment ticket for an installation credential.
	 *
	 * @param string $domain Configured site host.
	 * @param string $url Geolocation endpoint.
	 * @param string $ticket Short-lived ticket from the API.
	 */
	public static function enroll( $domain, $url, $ticket ) {
		if ( self::ENDPOINT !== $url || ! self::enabled() ) {
			return;
		}

		$lock = CFGP_API_State::lock( 'enrollment' );
		if ( ! $lock ) {
			return;
		}
		try {
			$auth = get_option( self::AUTH_OPTION );
			if ( ( $auth['domain'] ?? '' ) !== $domain ) {
				$auth = array(
					'domain' => $domain,
					'key'    => bin2hex( random_bytes( 32 ) ),
				);
			}
			if ( ! empty( $auth['token'] ) || ( $auth['retry'] ?? 0 ) > time() ) {
				return;
			}
			$id = self::id();
			if ( ! $id ) {
				return;
			}

			// Pin the credential request to the same first-party HTTPS endpoint.
			$auth['retry'] = time() + HOUR_IN_SECONDS;
			update_option( self::AUTH_OPTION, $auth, false );
			$response = CFGP_U::api_request(
				$url . 'installations',
				array(
					'domain'            => $domain,
					'installation_id'   => $id,
					'registration_key'  => $auth['key'],
					'enrollment_ticket' => $ticket,
				),
				array(),
				array(),
				false,
				true
			);
			if ( is_array( $response ) && 201 === (int) wp_remote_retrieve_response_code( $response ) ) {
				$body = json_decode( wp_remote_retrieve_body( $response ), true );
				if ( is_string( $body['token'] ?? null ) && preg_match( '/^[a-f0-9]{64}$/D', $body['token'] ) ) {
					update_option(
						self::AUTH_OPTION,
						array(
							'domain' => $domain,
							'token'  => $body['token'],
						),
						false
					);
				}
			} elseif ( is_array( $response ) ) {
				$retry = CFGP_API_State::retry_at( wp_remote_retrieve_header( $response, 'retry-after' ), time() );
				if ( $retry > $auth['retry'] ) {
					$auth['retry'] = $retry;
					update_option( self::AUTH_OPTION, $auth, false );
				}
			}
		} finally {
			CFGP_API_State::unlock( $lock );
		}
	}

	/**
	 * Determine whether installation authentication is enabled for this site.
	 *
	 * @return bool
	 */
	private static function enabled() {
		return ( ! defined( 'CFGP_API_INSTALLATION_AUTH' ) || CFGP_API_INSTALLATION_AUTH )
			&& 'POST' === CFGP_U::api_request_method( '/v3' );
	}
}
