<?php

/**
 * Main API class
 *
 * Project owner and publisher: INFINITUM FORM.
 *
 * @link          http://infinitumform.com/
 * @since         8.0.0
 *
 * @package       cf-geoplugin
 *
 * @author        Ivijan-Stefan Stipic
 *
 * @version       2.0.0
 */
// Prevent direct access.
if (!defined('WPINC')) {
    exit;
}

if (!defined('ABSPATH')) {
    exit;
}

if (!class_exists('CFGP_API', false)) :
    class CFGP_API extends CFGP_Global
    {
        public function __construct($dry_run = false)
        {
            try {
                if ($dry_run !== true) {
                    // Collect geo data
                    $return = $this->get();

                    // Fix response
                    if (!is_array($return)) {
                        $return = [];
                    }

                    // Add filter
                    $return = array_merge(
                        apply_filters('cfgp/api/default/fields', CFGP_Defaults::API_RETURN),
                        $return
                    );

                    // Merge all
                    $return = apply_filters('cfgp/api/results', $return, CFGP_Defaults::API_RETURN);

                    // Save API data to array
                    CFGP_Cache::set('API', $return);
                }
            } catch (Exception $e) {
                throw new ErrorException(esc_html('CFGP ERROR: ' . $e->getMessage()));
            }
        }

        /**
         * Fetch new geo informations
         *
         * @since    8.0.0
         */
        public static function lookup($ip, $property = [])
        {
            return self::instance(true)->get($ip, $property);
        }

        /**
         * Get cache key
         *
         * @since    8.0.0
         */
        public static function cache_key($ip, $property = [])
        {
            $spam_enabled = CFGP_Options::get('enable_spam_ip', 0) && CFGP_Options::get('enable_defender', 0);
            return self::cache_key_variant($ip, $property, $spam_enabled ? '_spam_check_v2' : '');
        }

        private static function cache_key_variant($ip, $property, $suffix)
        {
            $property = shortcode_atts(['dns' => CFGP_Options::get('enable_dns_lookup')], $property);
            $ip_slug = str_replace(['.', ':'], '_', $ip);
            return CFGP_U::hash($ip_slug . (empty($property['dns']) ? '' : '_dns') . $suffix);
        }

        private function renewal_domain($host)
        {
            $domain = strtolower(trim((string)$host));
            $domain = preg_replace('~^https?://~i', '', $domain);
            $domain = preg_replace('~^www\.~i', '', $domain);
            $domain = preg_replace('~/.*$~', '', $domain);
            $domain = preg_replace('~:\d+$~', '', $domain);

            return rtrim($domain, '.');
        }

        private function renewal_request_params($host)
        {
            $mode = $this->renewal_mode();
            if ($mode === 'off') {
                $this->renewal_debug('request_skipped', ['mode' => $mode, 'reason' => 'mode_off']);
                return [];
            }

            $license       = CFGP_License::get();
            $activation_id = (string)($license['id'] ?? '');
            $license_key   = (string)($license['key'] ?? '');
            $domain        = $this->renewal_domain($host);
            if (
                !preg_match('/^\d+$/', $activation_id)
                || empty($license_key)
                || empty($domain)
                || (!empty($license['domain']) && $license['domain'] !== $host)
                || !hash_equals($domain, (string)$host)
            ) {
                $this->renewal_debug('request_skipped', [
                    'mode' => $mode,
                    'reason' => 'missing_or_noncanonical_identity',
                    'endpoint_host' => $host,
                    'local_license_present' => !empty($license_key),
                    'activation_id_present' => $activation_id !== '',
                    'fingerprint_prepared' => false,
                    'geo_cache_bypassed' => false,
                    'renewal_headers_attached' => false,
                ]);
                return [];
            }

            $fingerprint = hash('sha256', $license_key . '|' . $host);
            $attempt_key = 'cfgp-license-renewal-attempt-' . $mode . '-' . hash('sha256', $activation_id . '|' . $host);
            if (CFGP_DB_Cache::get_geolocation($attempt_key)) {
                $this->renewal_debug('attempt_throttled', [
                    'mode' => $mode,
                    'activation_id' => $activation_id,
                    'fingerprint' => $fingerprint,
                    'endpoint_host' => $host,
                    'local_license_present' => true,
                    'activation_id_present' => true,
                    'fingerprint_prepared' => true,
                    'local_throttle_active' => true,
                    'geo_cache_bypassed' => false,
                    'renewal_headers_attached' => false,
                ]);
                return [];
            }

            $this->renewal_debug('request_generated', [
                'mode' => $mode,
                'activation_id' => $activation_id,
                'fingerprint' => $fingerprint,
                'endpoint_host' => $host,
                'local_license_present' => true,
                'activation_id_present' => true,
                'fingerprint_prepared' => true,
                'local_throttle_active' => false,
                'geo_cache_bypassed' => true,
                'renewal_headers_attached' => true,
            ]);

            return [
                'activation_id' => $activation_id,
                'fingerprint'   => $fingerprint,
                'attempt_key'   => $attempt_key,
            ];
        }

        private function renewal_debug($event, $context = [])
        {
            if ($this->renewal_mode() !== 'shadow'
                && (!defined('WP_DEBUG') || !WP_DEBUG || !defined('WP_DEBUG_LOG') || !WP_DEBUG_LOG)) {
                return;
            }

            $fields = [];
            foreach (['mode', 'activation_id', 'status', 'reason', 'endpoint_host', 'local_license_present', 'fingerprint_prepared', 'activation_id_present', 'local_throttle_active', 'geo_cache_bypassed', 'renewal_headers_attached'] as $field) {
                if (isset($context[$field])) {
                    $fields[] = $field . '=' . (is_bool($context[$field]) ? ($context[$field] ? 'true' : 'false') : (string)$context[$field]);
                }
            }

            error_log('cfgp renewal ' . $event . (empty($fields) ? '' : ' ' . implode(' ', $fields)));
        }

        private function renewal_mode()
        {
            $mode = apply_filters('cfgp/license/renewal/mode', 'active');

            return in_array($mode, ['off', 'shadow', 'active'], true) ? $mode : 'off';
        }

        private function renewal_request_headers($renewal_request)
        {
            if (empty($renewal_request)) {
                return [];
            }

            $headers = [
                'Accept'                         => 'application/json',
                'X-CFGP-Renewal-Activation-ID'   => $renewal_request['activation_id'],
                'X-CFGP-Renewal-Fingerprint'     => $renewal_request['fingerprint'],
            ];
            if ($this->renewal_mode() === 'shadow') {
                $headers['X-CFGP-Renewal-Debug'] = '1';
                $this->renewal_debug('headers_attached', ['mode' => 'shadow']);
            }
            return $headers;
        }

        private function sync_license_renewal($response, $host)
        {
            if ($this->renewal_mode() !== 'active' || empty($response['license_renewal']) || !is_array($response['license_renewal'])) {
                return;
            }

            $renewal = $response['license_renewal'];
            $this->renewal_debug('payload_received', [
                'activation_id' => ($renewal['activation_id'] ?? ''),
                'status' => ($renewal['status'] ?? ''),
            ]);
            $license = CFGP_License::get();
            $activation_id = (string)($license['id'] ?? '');
            if (
                !preg_match('/^\d+$/', $activation_id)
                || !isset($renewal['activation_id'], $renewal['expire'], $renewal['has_expired'], $renewal['status'])
                || !is_numeric($renewal['expire'])
                || (string)$renewal['activation_id'] !== $activation_id
            ) {
                $this->renewal_debug('sync_rejected', ['reason' => 'invalid_payload_or_activation']);
                return;
            }

            $status = strtolower((string)$renewal['status']);
            $has_expired = (int)$renewal['has_expired'];
            if ($status === 'active' && $has_expired === 0) {
                if ((int)$renewal['expire'] > 0 && (int)($license['expire'] ?? 0) > (int)$renewal['expire']) {
                    $this->renewal_debug('sync_rejected', ['reason' => 'stale_active_expiry']);
                    return;
                }
            } elseif (!in_array($status, ['expired', 'cancelled', 'refunded', 'revoked'], true)) {
                $this->renewal_debug('sync_rejected', ['reason' => 'unsupported_status', 'status' => $status]);
                return;
            }

            CFGP_License::set([
                'domain'      => $host,
                'expire'      => (int)$renewal['expire'],
                'expire_date' => (string)($renewal['expire_date'] ?? ''),
                'expired'     => ($status === 'active' && $has_expired === 0 ? 0 : 1),
                'status'      => ($status === 'active' && $has_expired === 0),
            ]);
            $this->renewal_debug('sync_applied', [
                'activation_id' => $activation_id,
                'status' => $status,
            ]);
        }

        /**
         * Get geo informations
         *
         * @since    8.0.0
         */
        private function get($ip = null, $property = [])
        {
            // Default fields
            $default_fields = apply_filters('cfgp/api/default/fields', CFGP_Defaults::API_RETURN);

            // Get IP
            if (!empty($ip)) {
                if (CFGP_IP::filter($ip) === false) {
                    return $this->with_browser_data($default_fields);
                }
            } else {
                $ip = CFGP_IP::get();
            }

            // If there is no IP return defaults
            if (empty($ip)) {
                return $this->with_browser_data($default_fields);
            }

            if (!empty($property['report_errors']) && empty($property['ip'])) {
                return ['error' => true, 'code' => 'invalid_ip', 'status' => 400];
            }

            // DNS control
            $check_dns = ($property['dns'] ?? CFGP_Options::get('enable_dns_lookup'));

            // Spam check
            $spam_check = ((
                CFGP_Options::get('enable_spam_ip', 0)
                && CFGP_Options::get('enable_defender', 0)
            ));

            // Get base currency
            if (isset($property['base_currency']) && $property['base_currency']) {
                $base_currency = $property['base_currency'];
            } elseif (CFGP_U::is_plugin_active('woocommerce/woocommerce.php') && CFGP_Options::get('enable-woocommerce', 0)) {
                $base_currency = (get_option('woocommerce_currency') ?? CFGP_Options::get('base_currency', 'USD'));
            } else {
                $base_currency = CFGP_Options::get('base_currency', 'USD');
            }

            $host = CFGP_U::api_site_host();
            $url = CFGP_Defaults::API[(CFGP_Options::get('enable_ssl', 0) ? 'ssl_' : '') . 'main'];
            $license = CFGP_License::get();
            $legacy_license_key = get_option('cf_geo_defender_api_key');
            $scope = hash('sha256', serialize([
                $host, $url, CFGP_VERSION, CFGP_U::api_request_method('/v3'),
                !defined('CFGP_API_INSTALLATION_AUTH') || CFGP_API_INSTALLATION_AUTH,
                $license['id'] ?? '', $license['domain'] ?? '', $license['key'] ?? '',
                $license['expire'] ?? 0, $license['status'] ?? false, $license['expired'] ?? false,
                $license['sku'] ?? '', $legacy_license_key,
            ]));
            $state = CFGP_API_State::read($scope);
            $cache_key = 'cfgp-api-' . self::cache_key($ip, $property);
            $balance_key = 'cfgp-api-balance-' . $scope;
            $cached = CFGP_DB_Cache::get_geolocation($cache_key);
            if (!$cached && !$spam_check) {
                // 9.0.9 used one cache key for both spam settings. Only reuse its geographic fields.
                $legacy_cache_key = 'cfgp-api-' . self::cache_key_variant($ip, $property, '_spam_check');
                $legacy = CFGP_DB_Cache::get_geolocation($legacy_cache_key);
                if (is_array($legacy) && ($legacy['ip'] ?? null) === $ip && empty($legacy['error'])) {
                    $cached = array_intersect_key($legacy, CFGP_Defaults::API_RETURN);
                    unset($cached['is_spam'], $cached['request_url']);
                }
            }
            $return = $cached ? $this->cached_response($cached, $balance_key, $state) : [];
            $ticket = '';

            if (!CFGP_U::service_connected()) {
                if (!$cached && !empty($property['report_errors'])) {
                    return [
                        'error' => true,
                        'error_message' => did_action('after_setup_theme')
                            ? esc_html__('GeoAPI requires your consent before connecting to the geolocation service. Please review and approve the request in Geo Controller to continue using GeoAPI.', 'cf-geoplugin')
                            : 'GeoAPI requires your consent before connecting to the geolocation service.',
                        'code' => 'geoapi_disconnected',
                        'status' => 503,
                    ];
                }
            } elseif (empty($state['retry']) || $state['retry'] <= time()) {
                $renewal = $this->renewal_request_params($host);
                if (!$cached || $renewal) {
                    $lock = CFGP_API_State::lock($state ? 'probe' : ($renewal ? 'renewal' : $cache_key));
                    if ($lock) {
                        try {
                            if ($state) {
                                $state = CFGP_API_State::read($scope, true);
                            } else {
                                if ($renewal && CFGP_DB_Cache::get_geolocation($renewal['attempt_key'])) {
                                    $renewal = [];
                                }
                            }
                            if (!$cached && !$renewal && ($updated_cache = CFGP_DB_Cache::get_geolocation($cache_key))) {
                                $cached = $updated_cache;
                                $return = $this->cached_response($cached, $balance_key, $state);
                            }
                            if ((!$cached || $renewal) && ($state['retry'] ?? 0) <= time()) {
                                $params = [
                                    'ip'           => $ip,
                                    'server_ip'    => CFGP_IP::server(),
                                    'timestamp'    => CFGP_TIME,
                                    'referer'      => $host,
                                    'license'      => $legacy_license_key,
                                    'base_convert' => $base_currency,
                                    'dns'          => $check_dns ? 'true' : 'false',
                                    'version'      => CFGP_VERSION,
                                    'spam_check'   => $spam_check ? 'true' : 'false',
                                ];
                                $result = $this->remote_lookup($url, $params, $renewal, $license);
                                $ticket = $result['ticket'];
                                $body = $result['body'];
                                $failure = CFGP_API_State::failure($result['http'], $body);
                                $balance = $body['available_lookup'] ?? null;
                                $exhausted = empty($body['error']) && is_numeric($balance) && (int)$balance === 0;
                                if ($failure || $exhausted) {
                                    CFGP_API_State::record($scope, $state, $failure ?: 'quota', $result);
                                } elseif ($state && $body && empty($body['error']) && $result['http'] < 300) {
                                    CFGP_API_State::clear($scope);
                                }

                                if (!$cached && !empty($property['report_errors']) && empty($body['error'])
                                    && ($failure || $result['http'] >= 400)) {
                                    return ['error' => true, 'status' => $result['http'] >= 400 ? $result['http'] : 503];
                                }

                                if ($body) {
                                    $response = apply_filters('cfgp/api/get/geodata', array_merge($default_fields, $body), $body, $default_fields);
                                    $this->sync_license_renewal($response, $host);
                                    unset($response['license_renewal']);

                                    if (!empty($response['error'])) {
                                        if ($result['http'] >= 400 && $result['http'] <= 599) {
                                            $response['status'] = $result['http'];
                                        }
                                        if (!$cached) {
                                            return $response;
                                        }
                                        if ($failure === 'quota') {
                                            $return['available_lookup'] = 0;
                                        }
                                    } elseif (!$failure && $result['http'] >= 200 && $result['http'] < 300) {
                                        $return = $this->format_response($response);
                                        $this->store_balance($balance_key, $balance);

                                        if (CFGP_U::dev_mode()) {
                                            $return['request_url'] = esc_url($url);
                                        }
                                        CFGP_DB_Cache::set_geolocation($cache_key, $return, MINUTE_IN_SECONDS * CFGP_SESSION);
                                    }
                                }
                            }
                        } finally {
                            CFGP_API_State::unlock($lock);
                            if ($ticket) {
                                CFGP_API_Installation::enroll($host, $url, $ticket);
                            }
                        }
                    }
                }
            } elseif (!$cached && ($state['reason'] ?? '') === 'quota') {
                return array_merge($default_fields, [
                    'error'            => true,
                    'code'             => 'limited',
                    'message'          => did_action('after_setup_theme') ? __('The daily geolocation lookup limit has been reached.', 'cf-geoplugin') : 'The daily geolocation lookup limit has been reached.',
                    'status'           => $state['http_status'] ?? 402,
                    'limited'          => 1,
                    'available_lookup' => 0,
                ]);
            } elseif (!$cached && ($state['reason'] ?? '') === 'version') {
                return array_merge($default_fields, [
                    'error'   => true,
                    'code'    => 'no_support',
                    'message' => did_action('after_setup_theme') ? __('This version of Geo Controller is unsupported by the API.', 'cf-geoplugin') : 'This version of Geo Controller is unsupported by the API.',
                    'status'  => $state['http_status'] ?? 505,
                ]);
            }

            if (!$return && !empty($property['report_errors'])) {
                $statuses = ['rate' => 429, 'authentication' => 401];
                return ['error' => true, 'status' => $state['http_status'] ?? $statuses[$state['reason'] ?? ''] ?? 503];
            }

            return apply_filters('cfgp/api/render/response', $this->with_browser_data($return));
        }

        private function with_browser_data(array $data)
        {
            $browser = CFGP_Browser::instance();
            return array_merge($data, [
                'browser'         => $browser->getBrowser(),
                'browser_version' => $browser->getVersion(),
                'platform'        => $browser->getPlatform(),
                'is_mobile'       => ($browser->isMobile() ? 1 : 0),
            ]);
        }

        private function store_balance($key, $balance)
        {
            if (is_numeric($balance)) {
                CFGP_DB_Cache::set_geolocation($key, ['remaining' => $balance], DAY_IN_SECONDS * 2);
            } elseif (in_array($balance, ['unlimited', 'lifetime'], true)) {
                $previous = CFGP_DB_Cache::get_geolocation($key);
                if (isset($previous['remaining']) && $previous['remaining'] !== $balance) {
                    CFGP_DB_Cache::set_geolocation($key, ['remaining' => $balance], DAY_IN_SECONDS * 2);
                }
            }
        }

        private function cached_response(array $return, $balance_key, array $state)
        {
            $client_date = new DateTimeImmutable(
                gmdate('c', CFGP_TIME),
                new DateTimeZone(date_default_timezone_get())
            );

            if (isset($return['timezone']) && $return['timezone'] !== date_default_timezone_get()) {
                if (in_array($return['timezone'], DateTimeZone::listIdentifiers(), true)) {
                    $new_client_date = $client_date->setTimeZone(new DateTimeZone($return['timezone']));
                } else {
                    $new_client_date    = $client_date->setTimeZone(new DateTimeZone('UTC'));
                    $return['timezone'] = 'UTC';
                }

                $return['timestamp_readable'] = $new_client_date->format('c');
                $return['timestamp']          = strtotime($return['timestamp_readable'] ?? '');
                $return['current_date']       = $new_client_date->format('F j, Y');
                $return['current_time']       = $new_client_date->format('H:i:s');
            } else {
                $return['timestamp_readable'] = $client_date->format('c');
                $return['timestamp']          = strtotime($return['timestamp_readable'] ?? '');
                $return['current_date']       = $client_date->format('F j, Y');
                $return['current_time']       = $client_date->format('H:i:s');
            }

            if (($state['reason'] ?? '') === 'quota') {
                $return['available_lookup'] = 0;
            } elseif (isset(($balance = CFGP_DB_Cache::get_geolocation($balance_key))['remaining'])) {
                $return['available_lookup'] = $balance['remaining'];
            }

            $start = explode(' ', CFGP_START_RUNTIME);
            $return['runtime'] = max(0, microtime(true) - (float)$start[0] - (float)($start[1] ?? 0));
            return $return;
        }

        private function format_response(array $response)
        {
            // Fix proxy
            if (empty($response['proxy'])) {
                $response['is_proxy'] = (CFGP_IP::is_proxy() ? 1 : 0);
            }

            // Is localhost
            $response['is_local_server'] = ($response['is_local_server'] ? 1 : 0);

            // Is is spam
            $response['is_spam'] = ($response['is_spam'] ? 1 : 0);

            // Is is tor
            $response['is_tor'] = ($response['is_tor'] ? 1 : 0);

            // Is is mobile
            $response['is_mobile'] = ($response['is_mobile'] ? 1 : 0);

            // Is is vat
            $response['is_vat'] = ($response['is_vat'] ? 1 : 0);

            // Is is EU
            $response['is_eu'] = ($response['is_eu'] ? 1 : 0);

            // Is is limited
            $response['limited'] = ($response['limited'] ? 1 : 0);

            // Escaping strings
            foreach ($response as $key => $value) {
                if (in_array($key, ['credit','error_message'], true)) {
                    $response[$key] = wp_kses_post($value ?? '');
                } elseif (absint($value) == $value || floatval($value) == $value) {
                    $response[$key] = esc_attr($value);
                } else {
                    $response[$key] = esc_html($value);
                }

                if (is_numeric($value)) {
                    $response[$key] = strpos((string)$value, '.') !== false ? floatval($value) : intval($value);
                }
            }

            return $response;
        }

        private function remote_lookup($url, array $params, array $renewal, array $license)
        {
            $host = $params['referer'];
            $request_params = apply_filters('cfgp/api/get/curl/pharams', $params);
        foreach (array_keys($request_params) as $name) {
            if (in_array(strtolower((string)$name), ['email', 'admin_email', 'wp_version', 'wordpress_version'], true)) {
                unset($request_params[$name]);
            }
        }
        if (in_array($request_params['license'] ?? null, [null, false, ''], true)) {
            unset($request_params['license']);
        }
            $headers = $this->renewal_request_headers($renewal);
            $primary = $url === CFGP_API_Installation::ENDPOINT;
            if ($primary && $host === 'localhost' && defined('CFGP_DEVELOPER_AUTHORIZATION')
                && is_string(CFGP_DEVELOPER_AUTHORIZATION) && trim(CFGP_DEVELOPER_AUTHORIZATION) !== '') {
                $headers['X-CFGP-Developer-Authorization'] = trim(CFGP_DEVELOPER_AUTHORIZATION);
            }

            // Offer enrollment only when the API receives this site's configured identity.
            $identity_matches = ($request_params['referer'] ?? '') === $host;
            $token = CFGP_API_Installation::token($host, $url);
            if ($token) {
                $headers['X-CFGP-Installation-Token'] = $token;
                $activation_id = (string)($license['id'] ?? '');
                if (preg_match('/^[1-9][0-9]{0,19}$/D', $activation_id) && !empty($license['key'])
                    && (empty($license['domain']) || $license['domain'] === $host)) {
                    $headers['X-CFGP-License-Activation-ID'] = $activation_id;
                    $message = 'v3-installation-license|' . $token . '|' . $host . '|' . $activation_id;
                    $headers['X-CFGP-License-Proof'] = hash_hmac('sha256', $message, $license['key']);
                }
            }
            if ($renewal) {
                CFGP_DB_Cache::set_geolocation($renewal['attempt_key'], 1, 6 * HOUR_IN_SECONDS);
            }

            $raw = CFGP_U::api_request($url, $request_params, $headers, [], false, true, true);
            $primary_response = $primary && $raw;
            if (!$raw && !$token) {
                $fallback = CFGP_Defaults::falback_api_endpoints($url);
                if ($fallback !== $url) {
                    $raw = CFGP_U::api_request($fallback, $request_params, $this->renewal_request_headers($renewal), [], false, true, true);
                }

            }

            $http = $raw ? (int)wp_remote_retrieve_response_code($raw) : 0;
            $body = $raw ? json_decode(wp_remote_retrieve_body($raw), true) : null;
            if ($token && $http >= 200 && $http < 300
                && (string)wp_remote_retrieve_header($raw, 'x-cfgp-installation-authenticated') !== '1') {
                $http = 503;
                $body = [
                    'error'   => true,
                    'code'    => 'service_unavailable',
                    'message' => __('The API could not confirm installation authentication.', 'cf-geoplugin'),
                    'status'  => $http,
                ];
            }
            return [
                'body'        => is_array($body) ? $body : [],
                'http'        => $http,
                'retry_after' => $raw ? wp_remote_retrieve_header($raw, 'retry-after') : '',
                'quota_reset' => $raw ? (string)wp_remote_retrieve_header($raw, 'x-cfgp-quota-reset') : '',
                'ticket'      => $primary_response && $identity_matches && !$token
                    && $this->can_enroll($body, $license)
                    ? (string)wp_remote_retrieve_header($raw, 'x-cfgp-enrollment-ticket') : '',
            ];
        }

        private function can_enroll($body, array $license)
        {
            $has_activation = !empty($license['id']) && !empty($license['key']);
            if (($body['available_lookup'] ?? '') === 'unlimited') {
                return $has_activation;
            }

            // A legacy activation may belong to a different site after a migration.
            return !$has_activation || !empty($license['domain']);
        }

        /*
         * Remove plugin cache
         */
        public static function remove_cache()
        {
            global $wpdb;

            if (is_multisite() && is_main_site() && is_main_network()) {
                // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching -- Direct query is required to clear plugin transients from multisite metadata rows.
                $wpdb->query(
                    "DELETE FROM `{$wpdb->sitemeta}`
                    WHERE `meta_key` LIKE '_transient_cfgp-api-%'
                       OR `meta_key` LIKE '_transient_timeout_cfgp-api-%'
                       OR `meta_key` LIKE '_site_transient_cfgp-api-%'
                       OR `meta_key` LIKE '_site_transient_timeout_cfgp-api-%'"
                ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery,WordPress.DB.DirectDatabaseQuery.NoCaching -- Clears plugin transients from the multisite meta table.
            } else {
                // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching -- Direct query is required to clear plugin transients from options rows.
                $wpdb->query(
                    "DELETE FROM `{$wpdb->options}`
                    WHERE `option_name` LIKE '_transient_cfgp-api-%'
                       OR `option_name` LIKE '_transient_timeout_cfgp-api-%'
                       OR `option_name` LIKE '_site_transient_cfgp-api-%'
                       OR `option_name` LIKE '_site_transient_timeout_cfgp-api-%'"
                ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery,WordPress.DB.DirectDatabaseQuery.NoCaching -- Clears plugin transients from the options table.
            }

            // Clear the related cache.
            CFGP_Cache::delete('API');
        }

        /*
         * Instance
         * @verson    1.0.0
         */
        public static function instance($dry_run = false)
        {
            $instance = CFGP_Cache::get(self::class . ($dry_run ? '_Dry' : null));

            if (!$instance) {
                $instance = CFGP_Cache::set(
                    self::class . ($dry_run ? '_Dry' : null),
                    new self($dry_run)
                );
            }

            return $instance;
        }
    }
endif;
