<?php

if (!defined('WPINC')) {
    exit;
}

/**
 * Generate Texteditor Shortcode Buttons
 *
 * @link          http://infinitumform.com/
 * @since         8.0.0
 *
 * @package       cf-geoplugin
 *
 * @author        Ivijan-Stefan Stipic
 */
if (!class_exists('CFGP_REST', false)) : class CFGP_REST extends CFGP_Global
{
    private static $return = [
        'error'         => true,
        'code'          => 400,
        'error_message' => 'Bad Request!',
    ];

    /*
     * Main REST namespace
     */
    const NAMESPACE = 'cf-geoplugin';

    /*
     * REST namespace version 1
     */
    const NAMESPACE_V1 = 'cf-geoplugin/v1';

    /*
     * Default API mode
     */
    protected $default_api_mode = 'ajax';

    /**
     * Return the supported public API transport mode.
     *
     * Existing installations and unsupported saved values must continue to use
     * the legacy AJAX API.
     *
     * @return string
     */
    public static function public_api_mode()
    {
        $mode = CFGP_Options::get('rest_api_mode', 'ajax');

        return in_array($mode, ['ajax', 'rest'], true) ? $mode : 'ajax';
    }

    /*
     * Main construct
     */
    private function __construct()
    {

        if (self::external_api_enabled()) {
            if (self::public_api_mode() === 'ajax') {
                $this->add_action('wp_ajax_cf_geoplugin_authenticate', 'ajax__authenticate');
                $this->add_action('wp_ajax_nopriv_cf_geoplugin_authenticate', 'ajax__authenticate');
                $this->add_action('wp_ajax_cf_geoplugin_lookup', 'ajax__lookup');
                $this->add_action('wp_ajax_nopriv_cf_geoplugin_lookup', 'ajax__lookup');
            } else {
                $this->add_action('rest_api_init', 'register_public_api_routes');
            }
        }

        /*
         * AJAX: Generate secret key
         */
        $this->add_action('wp_ajax_cfgp_rest_generate_secret_key', 'ajax__generate_secret_key');

        /*
         * AJAX: Delete access token
         */
        $this->add_action('wp_ajax_cfgp_rest_delete_access_token', 'ajax__delete_access_token');
    }

    /**
     * Require an explicit setting or evidence of an existing active integration.
     */
    private static function external_api_enabled()
    {
        $secret = self::get('secret_key');
        if (!CFGP_Options::get('enable_rest', 0) || !is_string($secret) || $secret === '') {
            return false;
        }

        $settings = CFGP_Options::get();
        $configured = $settings['enable_external_api'] ?? -1;
        if ((string)$configured !== '-1') {
            return (bool)$configured;
        }

        $existing = get_option('cfgp-existing-external-api', null);
        if ($existing === null && self::table_exists()) {
            global $wpdb;
            // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching -- Determine whether an existing integration was configured.
            $existing = $wpdb->get_var($wpdb->prepare("SELECT ID FROM {$wpdb->cfgp_rest_access_token} WHERE secret_key = %s AND active = 1 LIMIT 1", $secret)) ? 1 : 0;
            update_option('cfgp-existing-external-api', $existing, false);
        }

        return (bool)$existing;
    }

    #################################### REST VERSION ####################################

    /*
     * Request access token
     * https://somesite.com/wp-json/cf-geoplugin/v1/authenticate
     *
     * Accept POST/GET:
     * @pharam    string  action            -API action
     * @pharam    string  api_key           -API KEY
     * @pharam    string  secret_key        -API SECRET KEY
     * @pharam    string  app_name          -Name of the external app
     *
     * JSON:
     * @return    bool    error             -true/false
     * @return    string  error_message     -Return only when error exists
     * @return    int     code              -Allways exists
     * @return    string  access_token      -Return only when authentication is successful
     * @return    string  message           -Return only when authentication is successful
     */
    public function rest__authenticate(WP_REST_Request $request)
    {
        $result = $this->authenticate($this->rest_request_parameters($request, ['api_key', 'secret_key', 'app_name'], true));

        return new WP_REST_Response($result['data'], $result['status'], ['Cache-Control' => 'no-store']);
    }

    /*
     * Lookup IP address
     * https://somesite.com/wp-json/cf-geoplugin/v1/lookup
     *
     * Accept POST/GET:
     * @pharam    string  action            -API action
     * @pharam    string  api_key           -API KEY
     * @pharam    string  access_token      -API Access token
     * @pharam    string  ip                -IP
     * @pharam    string  base_currency     -Base currency
     *
     * JSON:
     * @return    bool    error             -true/false
     * @return    string  error_message     -Return only when error exists
     * @return    int     code              -Allways exists
     * @return    Geo informations
     */
    public function rest__lookup(WP_REST_Request $request)
    {
        $result = $this->lookup($this->rest_request_parameters($request, ['api_key', 'access_token', 'ip', 'base_currency']));

        return new WP_REST_Response($result['data'], $result['status'], ['Cache-Control' => 'no-store']);
    }

    /**
     * Register the credential-protected REST API routes.
     *
     * Authentication is performed by the callbacks with the submitted plugin
     * API key, secret key, or access token.
     */
    public function register_public_api_routes()
    {
        if (!self::external_api_enabled()) {
            return;
        }

        $public_permission = function () {
            if (!self::external_api_enabled()) {
                return new WP_Error('cfgp_rest_disabled', __('The external API is disabled.', 'cf-geoplugin'), ['status' => 403]);
            }
            return self::secure_external_request() ? true : new WP_Error('cfgp_https_required', __('Use HTTPS for external app requests.', 'cf-geoplugin'), ['status' => 403]);
        };

        register_rest_route(self::NAMESPACE_V1, '/authenticate', [
            'methods'             => ['POST'],
            'permission_callback' => $public_permission,
            'callback'            => [$this, 'rest__authenticate'],
            'args'                => $this->public_api_route_args(['api_key', 'secret_key', 'app_name']),
        ]);

        register_rest_route(self::NAMESPACE_V1, '/lookup', [
            'methods'             => ['GET', 'POST'],
            'permission_callback' => $public_permission,
            'callback'            => [$this, 'rest__lookup'],
            'args'                => $this->public_api_route_args(['api_key', 'access_token', 'ip', 'base_currency']),
        ]);
    }

    /**
     * REST route argument schema for public API parameters.
     *
     * @param array $parameters Parameter names.
     * @return array
     */
    public function public_api_route_args($parameters)
    {
        $args = [];

        foreach ($parameters as $parameter) {
            $args[$parameter] = [
                // The shared handlers retain the legacy missing-parameter
                // response bodies and HTTP statuses.
                'required'          => false,
                'sanitize_callback' => [$this, 'sanitize_public_api_parameter'],
                'validate_callback' => [$this, 'validate_public_api_parameter'],
            ];
        }

        return $args;
    }

    /**
     * Sanitize a scalar public API argument.
     *
     * @param mixed $value Parameter value.
     * @return string
     */
    public function sanitize_public_api_parameter($value)
    {
        return is_string($value) && strlen($value) <= 512 ? sanitize_text_field($value) : '';
    }

    /**
     * Reject structured public API argument values.
     *
     * @param mixed $value Parameter value.
     * @return bool
     */
    public function validate_public_api_parameter($value)
    {
        return is_string($value) && strlen($value) <= 512;
    }

    /**
     * Read REST request parameters with the same scalar normalization as AJAX.
     *
     * @param WP_REST_Request $request Request object.
     * @param array           $allowed Allowed parameter names.
     * @param bool            $only_present Keep only submitted parameters.
     * @return array
     */
    private function rest_request_parameters(WP_REST_Request $request, $allowed, $only_present = false)
    {
        $parameters = [];
        $body = $request->is_json_content_type() ? $request->get_json_params() : $request->get_body_params();
        if (!$only_present && $request->get_method() === 'GET') {
            $body = self::lookup_header_parameters(
                $request->get_header('x-cfgp-api-key'), $request->get_header('authorization'), $request->get_query_params()
            );
        }
        foreach ($allowed as $field) {
            if (!$only_present || isset($body[$field])) {
                $parameters[$field] = $this->sanitize_public_api_parameter($body[$field] ?? null);
            }
        }

        return $parameters;
    }

    ################################## END REST VERSION ##################################

    /*======================*/

    #################################### AJAX VERSION ####################################

    /*
     * Request access token
     * https://somesite.com/wp-admin/admin-ajax.php?action=cf_geoplugin_authenticate
     *
     * Accept POST/GET:
     * @pharam    string  action            -API action
     * @pharam    string  api_key           -API KEY
     * @pharam    string  secret_key        -API SECRET KEY
     * @pharam    string  app_name          -Name of the external app
     *
     * JSON:
     * @return    bool    error             -true/false
     * @return    string  error_message     -Return only when error exists
     * @return    int     code              -Allways exists
     * @return    string  access_token      -Return only when authentication is successful
     * @return    string  message           -Return only when authentication is successful
     */
    private static function token_is_current($record)
    {
        $created = $record->date_created ?? '';
        if (!is_string($created) || !preg_match('/^[0-9]{4}-[0-9]{2}-[0-9]{2} [0-9]{2}:[0-9]{2}:[0-9]{2}$/D', $created)) {
            return false;
        }
        $issued = strtotime($created . ' UTC');
        if ($issued === false || $issued > time() + MINUTE_IN_SECONDS) {
            return false;
        }
        $now = time();
        if (strpos((string)($record->token ?? ''), '_') !== false) {
            $epoch = (int)get_option('cfgp-rest-token-policy-start', 0);
            if (!$epoch) {
                add_option('cfgp-rest-token-policy-start', $now, '', false);
                $epoch = (int)get_option('cfgp-rest-token-policy-start', $now);
            }
            // Existing tokens get one bounded transition window without changing their values.
            $issued = max($issued, $epoch);
        }
        return $issued > $now - 90 * DAY_IN_SECONDS;
    }

    private function authenticate($GET)
    {
        if (isset($GET['api_key'], $GET['secret_key'], $GET['app_name']) && is_string($GET['api_key']) && is_string($GET['secret_key']) && is_string($GET['app_name']) && sanitize_title($GET['app_name']) !== '') {
            $api_key    = get_option(CFGP_NAME . '-ID');
            $secret_key = CFGP_REST::get('secret_key');

            if (is_string($api_key) && $api_key !== '' && hash_equals($api_key, $GET['api_key'])) {
                if (is_string($secret_key) && $secret_key !== '' && hash_equals($secret_key, $GET['secret_key'])) {
                    $app_name = sanitize_title($GET['app_name']);

                    global $wpdb;
                    // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching -- Direct query is required to read plugin-owned REST access token rows using prepared values.
                    $get_token = $wpdb->get_row($wpdb->prepare(
                        "SELECT ID, token, lookup, active, date_created FROM {$wpdb->cfgp_rest_access_token} WHERE secret_key = %s AND app_name = %s",
                        $secret_key,
                        $app_name
                    ));

                    if (isset($get_token->active) && !(int)$get_token->active) {
                        return ['data' => array_merge(self::$return, ['error_message' => __('Access token was revoked.', 'cf-geoplugin')]), 'status' => 403];
                    }
                    if (isset($get_token->token) && self::token_is_current($get_token)) {
                        $access_token = $get_token->token;
                        // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching -- Direct query is required to update plugin-owned REST access token usage counters.
                        $wpdb->update(
                            $wpdb->cfgp_rest_access_token,
                            [
                                'lookup' => (intval($get_token->lookup) + 1),
                            ],
                            [
                                'ID' => $get_token->ID,
                            ],
                            [
                                '%d',
                            ],
                            [
                                '%d',
                            ]
                        );
                    } else {
                        $access_token = bin2hex(random_bytes(32));
                        $token_data = [
                            'secret_key' => $secret_key,
                            'token' => $access_token,
                            'app_name' => $app_name,
                            'app_name_original' => $GET['app_name'],
                        ];
                        if (isset($get_token->ID)) {
                            $token_data['date_created'] = gmdate('Y-m-d H:i:s');
                            // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching -- Update the plugin-owned token table directly so a rotated token takes effect immediately.
                            $saved = $wpdb->update($wpdb->cfgp_rest_access_token, $token_data, ['ID' => $get_token->ID, 'active' => 1]);
                        } else {
                            // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery -- WordPress has no storage API for this plugin-owned token table.
                            $saved = $wpdb->insert($wpdb->cfgp_rest_access_token, $token_data);
                        }
                        if (!$saved) {
                            return ['data' => array_merge(self::$return, ['error_message' => __('Could not issue an access token.', 'cf-geoplugin')]), 'status' => 503];
                        }
                    }

                    return [
                        'data' => array_merge(self::$return, [
                            'error'         => false,
                            'error_message' => null,
                            'access_token'  => $access_token,
                            'code'          => 200,
                        ]),
                        'status' => 200,
                    ];
                } else {
                    return [
                        'data' => array_merge(self::$return, [
                            'error_message' => __('Secret key is invalid.', 'cf-geoplugin'),
                        ]),
                        'status' => 400,
                    ];
                }
            } else {
                return [
                    'data' => array_merge(self::$return, [
                        'error_message' => __('API key is invalid.', 'cf-geoplugin'),
                    ]),
                    'status' => 400,
                ];
            }
        } else {
            return [
                'data' => array_merge(self::$return, [
                    'error_message' => __('Required fields are not defined.', 'cf-geoplugin'),
                ]),
                'status' => 400,
            ];
        }
    }

    /**
     * Legacy AJAX wrapper for public API authentication.
     */
    private static function secure_external_request()
    {
        $remote_addr = isset($_SERVER['REMOTE_ADDR']) && is_string($_SERVER['REMOTE_ADDR'])
            ? sanitize_text_field(wp_unslash($_SERVER['REMOTE_ADDR']))
            : '';

        return is_ssl() || (CFGP_U::api_site_host() === 'localhost'
            && in_array($remote_addr, ['127.0.0.1', '::1'], true));
    }

    private static function lookup_header_parameters($key, $authorization, array $query)
    {
        return [
            'api_key' => $key,
            'access_token' => is_string($authorization) && preg_match('/^Bearer ([a-z0-9_]+)$/iD', $authorization, $match) ? $match[1] : '',
            'ip' => $query['ip'] ?? '',
            'base_currency' => $query['base_currency'] ?? '',
        ];
    }

    private function ajax_external_parameters($allowed, $lookup = false)
    {
        $method = isset($_SERVER['REQUEST_METHOD']) && is_string($_SERVER['REQUEST_METHOD'])
            ? sanitize_text_field(wp_unslash($_SERVER['REQUEST_METHOD']))
            : '';
        if (!self::secure_external_request() || ($method !== 'POST' && !($lookup && $method === 'GET'))) {
            wp_send_json(['error' => true, 'code' => 403, 'error_message' => __('Use HTTPS POST for external app requests.', 'cf-geoplugin')], 403);
        }
        if ($method === 'GET') {
            $key = $this->sanitize_public_api_parameter(isset($_SERVER['HTTP_X_CFGP_API_KEY']) && is_string($_SERVER['HTTP_X_CFGP_API_KEY'])
                ? wp_unslash($_SERVER['HTTP_X_CFGP_API_KEY']) : '');
            $raw_authorization = isset($_SERVER['HTTP_AUTHORIZATION']) && is_string($_SERVER['HTTP_AUTHORIZATION'])
                ? wp_unslash($_SERVER['HTTP_AUTHORIZATION']) : '';
            $authorization = $this->sanitize_public_api_parameter($raw_authorization);
            if ($authorization !== $raw_authorization) {
                $authorization = '';
            }
            $query = [];
            foreach (['ip', 'base_currency'] as $field) {
                $query[$field] = $this->sanitize_public_api_parameter(isset($_GET[$field]) && is_string($_GET[$field]) ? wp_unslash($_GET[$field]) : '');
            }
            return array_intersect_key(self::lookup_header_parameters($key, $authorization, $query), array_fill_keys($allowed, true));
        }

        $parameters = [];
        foreach ($allowed as $field) {
            $parameters[$field] = $this->sanitize_public_api_parameter(isset($_POST[$field]) && is_string($_POST[$field]) ? wp_unslash($_POST[$field]) : '');
        }
        return $parameters;
    }

    public function ajax__authenticate()
    {
        $result = $this->authenticate($this->ajax_external_parameters(['api_key', 'secret_key', 'app_name']));

        nocache_headers();
        wp_send_json($result['data'], $result['status']);
    }

    /*
     * Lookup IP address
     * https://somesite.com/wp-admin/admin-ajax.php?action=cf_geoplugin_lookup
     *
     * Accept POST/GET:
     * @pharam    string  action            -API action
     * @pharam    string  api_key           -API KEY
     * @pharam    string  access_token      -API Access token
     * @pharam    string  ip                -IP
     * @pharam    string  base_currency     -Base currency
     *
     * JSON:
     * @return    bool    error             -true/false
     * @return    string  error_message     -Return only when error exists
     * @return    int     code              -Allways exists
     * @return    Geo informations
     */
    private function lookup($GET)
    {
        $api_key    = get_option(CFGP_NAME . '-ID');
        $secret_key = CFGP_REST::get('secret_key');

        if (is_string($api_key) && $api_key !== '' && is_string($secret_key) && $secret_key !== '' && is_string($GET['api_key'] ?? null) && hash_equals($api_key, $GET['api_key']) && is_string($GET['access_token'] ?? null) && $GET['access_token'] !== '') {
            global $wpdb;

            // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching -- Direct query is required to read plugin-owned REST access token rows using prepared values.
            $confirm_token = $wpdb->get_row($wpdb->prepare(
                "SELECT ID, token, lookup, date_created FROM {$wpdb->cfgp_rest_access_token} WHERE secret_key = %s AND token = %s AND active = 1",
                $secret_key,
                $GET['access_token']
            ));

            if (isset($confirm_token->ID) && hash_equals($confirm_token->token, $GET['access_token']) && self::token_is_current($confirm_token)) {
                if (empty($GET['ip']) || !is_string($GET['ip']) || CFGP_IP::filter($GET['ip']) === false) {
                    return ['data' => array_merge(self::$return, ['code' => 400, 'error_message' => __('A valid IP address is required.', 'cf-geoplugin')]), 'status' => 400];
                }
                $api = CFGP_API::lookup($GET['ip'] ?? '', $GET + ['report_errors' => true]);

                // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching -- Direct query is required to update plugin-owned REST access token usage counters.
                $wpdb->update(
                    $wpdb->cfgp_rest_access_token,
                    [
                        'lookup' => (intval($confirm_token->lookup) + 1),
                    ],
                    [
                        'ID' => $confirm_token->ID,
                    ],
                    [
                        '%d',
                    ],
                    [
                        '%d',
                    ]
                );

                if (!empty($api['error']) || empty($api['ip'])) {
                    $status = (int)($api['status'] ?? 503);
                    $status = $status >= 400 && $status <= 599 ? $status : 503;
                    return [
                        'data' => array_merge(self::$return, $api, [
                            'error' => true,
                            'error_message' => $api['error_message'] ?? $api['message'] ?? __('Geolocation is unavailable.', 'cf-geoplugin'),
                            'code' => $api['code'] ?? $status,
                        ]),
                        'status' => $status,
                    ];
                }

                return [
                    'data' => array_merge(self::$return, $api, [
                        'error'         => false,
                        'error_message' => null,
                        'code'          => 200,
                    ]),
                    'status' => 200,
                ];
            } else {
                return [
                    'data' => array_merge(self::$return, [
                        'error_message' => __('Access token is invalid.', 'cf-geoplugin'),
                    ]),
                    'status' => 400,
                ];
            }
        } else {
            return [
                'data' => array_merge(self::$return, [
                    'error_message' => __('API key is invalid.', 'cf-geoplugin'),
                ]),
                'status' => 400,
            ];
        }
    }

    /**
     * Legacy AJAX wrapper for public IP lookups.
     */
    public function ajax__lookup()
    {
        $result = $this->lookup($this->ajax_external_parameters(['api_key', 'access_token', 'ip', 'base_currency'], true));

        nocache_headers();
        wp_send_json($result['data'], $result['status']);
    }

    /*
     * Generate REST Secret key
     */
    public function ajax__generate_secret_key()
    {
		if (
			!current_user_can('manage_options')
			|| !wp_verify_nonce(CFGP_U::request_string('nonce'), CFGP_NAME . '-secret-key')
		) {
			wp_die('ERROR!', 403);
		}
		

		$secret_key = CFGP_U::generate_token(5) .'_'. CFGP_U::generate_token(28) .'_'. CFGP_U::generate_token(8);
		self::set('secret_key', $secret_key);

		// Delete all access tokens
		global $wpdb;
		// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching -- Direct query is required to rotate plugin-owned REST access token rows.
		$wpdb->query($wpdb->prepare(
			"DELETE FROM {$wpdb->cfgp_rest_access_token} WHERE secret_key NOT LIKE %s",
			$secret_key
		));

		echo esc_html($secret_key);
        exit;
    }

    /*
     * Delete access token from database
     */
    public function ajax__delete_access_token()
    {
		if (
			!current_user_can('manage_options')
			|| !wp_verify_nonce(CFGP_U::request_string('nonce'), CFGP_NAME . '-token-remove')
		) {
			wp_die(-1, 403);
		}

		global $wpdb;
		// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching -- Direct query is required to delete a plugin-owned REST access token row by prepared ID.
		$wpdb->query($wpdb->prepare(
			"DELETE FROM {$wpdb->cfgp_rest_access_token} WHERE ID = %d",
			CFGP_U::request_int('token_id')
		));
		echo 1;
        exit;
    }

    ################################## END AJAX VERSION ##################################

    /*======================*/

    #################################### CACHE CONTROL ####################################

    /*
     *  Adding Important internal REST Endpoints for AJAX calls
     *
     *  @version     1.0.0
     *  @endpoint    json      /wp-json/{self::NAMESPACE_V1}/return
     */
    public static function rest_api_init_v1_return()
    {
        add_action('rest_api_init', function () {

            $namespace = self::NAMESPACE_V1;

            // Return complete JSON response
            register_rest_route($namespace, '/return', [
                'methods'             => ['GET', 'POST'],
                'permission_callback' => '__return_true',
                'callback'            => function (WP_REST_Request $data) {

                    if (CFGP_U::KEY() !== $data->get_param('key')) {
                        return new WP_REST_Response([
                            'error'         => true,
                            'code'          => 'not_authorized',
                            'error_message' => __('You are not authorized to access this information.', 'cf-geoplugin'),
                            'status'        => 404,
                        ], 404);
                    }

                    return new WP_REST_Response(CFGP_U::public_geolocation());
                },
                'args' => [
                    'key' => [
                        'validate_callback' => function ($param, $request, $key) {
                            return !empty($param);
                        },
                        'required' => true,
                    ],
                ],
            ], [], true);

            // Return individual responses
            register_rest_route($namespace, '/return/(?P<pharam>[\w\d\-_]+)', [
                'methods'             => ['GET', 'POST'],
                'permission_callback' => '__return_true',
                'callback'            => function (WP_REST_Request $data) {

                    if (CFGP_U::KEY() !== $data->get_param('key')) {
                        return new WP_REST_Response([
                            'error'         => true,
                            'code'          => 'not_authorized',
                            'error_message' => __('You are not authorized to access this information.', 'cf-geoplugin'),
                            'status'        => 404,
                        ], 404);
                    }

                    $values = CFGP_U::public_geolocation();
                    $field = $data->get_param('pharam');
                    if (!is_string($field) || !array_key_exists($field, $values)) {
                        return new WP_REST_Response(['error' => true, 'code' => 'field_not_available'], 404);
                    }

                    return new WP_REST_Response([
                        'response'      => $values[$field],
                        'error'         => CFGP_U::api('error'),
                        'status'        => CFGP_U::api('status'),
                    ]);
                },
                'args' => [
                    'name' => [
                        'validate_callback' => function ($param, $request, $key) {
                            return (preg_match('/[a-z0-9\-_]+/', $param) !== false);
                        },
                        'pharam' => true,
                    ],
                    'key' => [
                        'validate_callback' => function ($param, $request, $key) {
                            return !empty($param);
                        },
                        'required' => true,
                    ],
                ],
            ], [], true);

            // Fix Shortcode cache
            register_rest_route($namespace, '/cache/shortcode', [
                'methods'             => ['GET', 'POST'],
                'permission_callback' => '__return_true',
                'callback'            => function (WP_REST_Request $data) {

                    header('Cache-Control: private, no-store');

                    $transient_id = sanitize_text_field($data->get_param('nonce'));
                    $type         = sanitize_text_field($data->get_param('type'));

                    // Stop on the bad request
                    if (CFGP_U::request_string('action') != 'cf_geoplugin_shortcode_cache') {
                        header_remove('Cache-Control');

                        return new WP_REST_Response(
                            [
                                'response'      => null,
                                'error'         => true,
                                'error_message' => __('You are not authorized to access this information!', 'cf-geoplugin'),
                                'status'        => 403,
                            ]
                        );
                    }

                    // Check if the transient exists
                    if ($data = CFGP_U::public_cache_entry($transient_id, 'shortcode')) {
                        $content   = wp_kses_post($data['content']);
                        $default   = wp_kses_post($data['default']);
                        $shortcode = sanitize_text_field($data['shortcode']);
                        $options   = $data['options']; // sanitization is below
                        $post_id   = sanitize_text_field($data['post_id']);
                        $hash      = sanitize_text_field($data['hash']);
                        $key       = sanitize_text_field($data['key']);

                        // Secret Key do not match
                        if (CFGP_U::CACHE_KEY() !== $key) {
                            header_remove('Cache-Control');

                            return new WP_REST_Response([
                                'error'         => true,
                                'code'          => 'not_authorized',
                                'error_message' => __('You are not authorized to access this information.', 'cf-geoplugin'),
                                'status'        => 403,
                            ]);
                        }

                        // If shortcode and transient do not match
                        if ($hash !== $transient_id || $shortcode !== $type) {
                            header_remove('Cache-Control');

                            return new WP_REST_Response([
                                'response'      => null,
                                'error'         => true,
                                'error_message' => __('You are not authorized to access this information.', 'cf-geoplugin'),
                                'status'        => 400,
                            ]);
                        }

                        $conditional = CFGP_Shortcodes::cached_conditional($shortcode, $options, $content, $default);
                        if ($conditional !== null) {
                            return new WP_REST_Response([
                                'response' => $conditional,
                                'error' => false,
                                'error_message' => '',
                                'status' => 200,
                            ]);
                        }

                        // Build shortcode attributes and sanitize them
                        $attr = [];

                        if (!empty($options) && is_array($options)) {
                            foreach ($options as $key => $value) {
                                $value = sanitize_text_field($value);

                                if (!is_numeric($key)) {
                                    $attr[] = sanitize_key($key) . '="' . esc_attr($value) . '"';
                                } else {
                                    $attr[] = esc_attr($value);
                                }
                            }
                        }

                        $attr = (!empty($attr) ? ' ' . join(' ', $attr) : '');
                        $attr = str_replace(' cache', '', $attr) . ' no_cache';

                        // Build a new shortcode with geo data
                        $output = $content;

                        // For the flags
                        if ($shortcode === 'cfgeo_flag') {
                            $shortcode_str = '[cfgeo_flag' . $attr . ']';
                        }
                        // For the advanced shortcode
                        elseif (preg_match('/cfgeo_([a-z_]+)/i', $shortcode, $match)) {
                            $shortcode_str = '[cfgeo return="' . esc_attr($match[1]) . '"' . $attr . ']';
                        }
                        // For the standard shortcodes
                        else {
                            $shortcode_str = empty($default)
                                ? '[' . $shortcode . $attr . ']'
                                : '[' . $shortcode . $attr . ']' . $content . '[/' . $shortcode . ']';
                        }

                        // Apply wp_kses to the processed shortcode string
                        $output = wp_kses(
                            CFGP_U::render_public_shortcodes($shortcode_str),
                            CFGP_U::allowed_html_tags_for_page()
                        );

                        return new WP_REST_Response([
                            'response'      => $output,
                            'error'         => false,
                            'error_message' => '',
                            'status'        => 200,
                        ]);
                    }
                    // If the transient does not exist, return an error
                    header_remove('Cache-Control');

                    return new WP_REST_Response([
                        'response'      => null,
                        'error'         => true,
                        'error_message' => __('No cached content found.', 'cf-geoplugin'),
                        'status'        => 400,
                    ]);
                },
                'args' => [
                    'nonce' => [
                        'validate_callback' => function ($param, $request, $key) {
                            return !empty($param);
                        },
                        'required' => true,
                    ],
                    'type' => [
                        'validate_callback' => function ($param, $request, $key) {
                            return !empty($param);
                        },
                        'required' => true,
                    ],
                    'action' => [
                        'validate_callback' => function ($param, $request, $key) {
                            return !empty($param);
                        },
                        'required' => true,
                    ],
                ],
            ]);

            // Fix Banner cache
            register_rest_route($namespace, '/cache/banner', [
                'methods'             => ['GET', 'POST'],
                'permission_callback' => '__return_true',
                'callback'            => function (WP_REST_Request $data) {

                    header('Cache-Control: private, no-store');

                    // Stop on the bad request
                    if (CFGP_U::request_string('action') != 'cf_geoplugin_banner_cache') {
                        header_remove('Cache-Control');

                        return new WP_REST_Response(
                            [
                                'response'      => null,
                                'error'         => true,
                                'error_message' => __('You are not authorized to access this information!', 'cf-geoplugin'),
                                'status'        => 403,
                            ]
                        );
                    }

                    // Stop if transient not exists
                    $transient_id = CFGP_U::request_string('nonce');
                    $data         = CFGP_U::public_cache_entry($transient_id, 'banner');

                    if (!$data) {
                        header_remove('Cache-Control');

                        return new WP_REST_Response([
                            'error'         => true,
                            'code'          => 'not_authorized',
                            'error_message' => __('You are not authorized to access this information.', 'cf-geoplugin'),
                            'status'        => 403,
                        ]);
                    }

                    // Stop if hidden key not exists
                    if (sanitize_text_field($data['key']) !== CFGP_U::CACHE_KEY()) {
                        header_remove('Cache-Control');

                        return new WP_REST_Response([
                            'error'         => true,
                            'code'          => 'not_authorized',
                            'error_message' => __('You are not authorized to access this information.', 'cf-geoplugin'),
                            'status'        => 400,
                        ]);
                    }

                    // Let's keep proper transient
                    if (sanitize_text_field($data['hash']) !== $transient_id) {
                        header_remove('Cache-Control');

                        return new WP_REST_Response([
                            'error'         => true,
                            'code'          => 'not_authorized',
                            'error_message' => __('You are not authorized to access this information.', 'cf-geoplugin'),
                            'status'        => 400,
                        ]);
                    }

                    $return = [
                        'response' => null,
                    ];

                    $setup = [
                        'id'             => absint(sanitize_text_field($data['id'])),
                        'posts_per_page' => absint(sanitize_text_field($data['posts_per_page'])),
                        'class'          => sanitize_text_field($data['class']),
                    ];

                    $cont = sanitize_textarea_field($data['content']);

                    // Stop if ID is not good
                    if (!(intval($setup['id']) > 0)) {
                        $return['response'] = $cont;

                        return new WP_REST_Response(array_merge(
                            $return,
                            [
                                'error'         => false,
                                'error_message' => '',
                                'status'        => 200,
                            ]
                        ));
                    }

                    $exact = CFGP_U::request_int('exact');

                    $posts_per_page = absint($setup['posts_per_page']);

                    global $wpdb;

                    $country     = CFGP_U::api('country_code');
                    $country_sql = '%"' . $wpdb->esc_like(esc_sql($country)) . '"%';

                    $region     = CFGP_U::api('region');
                    $region_sql = '%"' . $wpdb->esc_like(esc_sql(sanitize_title(CFGP_U::transliterate($region)))) . '"%';

                    $city     = CFGP_U::api('city');
                    $city_sql = '%"' . $wpdb->esc_like(esc_sql(sanitize_title(CFGP_U::transliterate($city)))) . '"%';

                    // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching -- Direct prepared post lookup is intentional for this REST banner resolution query.
                    $post = $wpdb->get_row($wpdb->prepare(
                        "
						SELECT
							`banner`.`ID`,
							`banner`.`post_title`,
							`banner`.`post_content`
						FROM
							`{$wpdb->posts}` AS `banner`
						LEFT JOIN
							`{$wpdb->postmeta}` AS `c` ON `c`.`post_id` = `banner`.`ID` AND `c`.`meta_key` = 'cfgp-banner-location-country'
						LEFT JOIN
							`{$wpdb->postmeta}` AS `r` ON `r`.`post_id` = `banner`.`ID` AND `r`.`meta_key` = 'cfgp-banner-location-region'
						LEFT JOIN
							`{$wpdb->postmeta}` AS `s` ON `s`.`post_id` = `banner`.`ID` AND `s`.`meta_key` = 'cfgp-banner-location-city'
						WHERE
							`banner`.`ID` = %d
							AND `banner`.`post_type` = 'cf-geoplugin-banner'
							AND `post_status` = 'publish' AND `banner`.`post_password` = ''
							AND (`c`.`meta_value` LIKE %s OR `c`.`meta_value` IS NULL)
							AND (`r`.`meta_value` LIKE %s OR `r`.`meta_value` IS NULL)
							AND (`s`.`meta_value` LIKE %s OR `s`.`meta_value` IS NULL)
						LIMIT 1
					",
                        absint($setup['id']),
                        $country_sql,
                        $region_sql,
                        $city_sql
                    ));

                    $content = '';
                    $save    = null;

                    if ($post && CFGP_Geo_Banner::legacy_rules_match($post->ID, $country, $region, $city)) {
                        $post->post_content = CFGP_U::render_public_shortcodes($post->post_content);
                        $post->post_content = CFGP_U::the_content($post->post_content);
                        $save               = $post->post_content;
                    }

                    // Return banner
                    if (!empty($save)) {
                        $content = CFGP_U::fragment_caching($save, false);
                    }

                    // Format defaults
                    if (!empty($cont) && empty($content)) {
                        $content = CFGP_U::render_public_shortcodes($cont);
                        $content = CFGP_U::the_content($content);
                    }

                    $return['response'] = wp_kses_post($content);

                    return new WP_REST_Response(array_merge(
                        $return,
                        [
                            'error'         => false,
                            'error_message' => '',
                            'status'        => 200,
                        ]
                    ));
                },
                'args' => [
                    'nonce' => [
                        'validate_callback' => function ($param, $request, $key) {
                            return !empty($param);
                        },
                        'required' => true,
                    ],
                    'id' => [
                        'validate_callback' => function ($param, $request, $key) {
                            return !empty($param);
                        },
                        'required' => true,
                    ],
                    'action' => [
                        'validate_callback' => function ($param, $request, $key) {
                            return !empty($param);
                        },
                        'required' => true,
                    ],
                ],
            ], [], true);
        });
    }

    ################################## END CACHE CONTROL ##################################

    /*======================*/

    ##################################### ASSETS AREA #####################################

    /*
     * Get plugin license
     *
     * @pharam   (string)   $name          If exists, return value for single option, if empty return all options
     * @pharam   (string)   $default       Default values
     *
     * @return   (mixed)                   plugin option/s
     */
    private static function settings_cache_key()
    {
        return CFGP_NETWORK_ADMIN ? 'rest-network-' . get_current_network_id() : 'rest-site-' . get_current_blog_id();
    }

    public static function get($name = false, $default = null)
    {
        // Get cache
        $get_option = CFGP_Cache::get(self::settings_cache_key());

        // If cache is empty, get from the database
        if (!$get_option) {
            $get_option = CFGP_Cache::set(
                self::settings_cache_key(),
                wp_parse_args(
                    (CFGP_NETWORK_ADMIN ? get_site_option(CFGP_NAME . '-rest') : get_option(CFGP_NAME . '-rest')),
                    CFGP_Defaults::REST
                )
            );
        }

        // Search and return
        if ($get_option) {
            if ($name === false) {
                return apply_filters('cfgp/rest/get', $get_option, $default);
            } else {
                if (isset($get_option[$name])) {
                    // Return values
                    return apply_filters('cfgp/rest/get', ((!empty($get_option[$name]) || $get_option[$name] === 0) ? $get_option[$name] : $default), $default);
                }
            }
        }

        // Show default
        return apply_filters('cfgp/rest/get', $default, $default);
    }

    /*
     * Set plugin license
     *
     * @pharam   (string|array)   $name_or_array       array of option name and values or just single option name
     * @pharam   (string)         $value               if single option name is set, this is the value
     *
     * @return   (array)                               plugin options
     */
    public static function set($name_or_array = [], $value = null)
    {

        // Get plugin options
        $options = self::get();

        // Get default keys
        $filter = apply_filters('cfgp/rest/set/filter', array_keys(CFGP_Defaults::REST));

        // Collect and set new values
        if (!empty($name_or_array)) {
            if (is_array($name_or_array)) {
                foreach ($name_or_array as $key => $val) {
                    if (in_array($key, $filter, true) !== false) {
                        $options[$key] = CFGP_Options::sanitize($val);
                    }
                }
            } elseif (!is_numeric($name_or_array) && is_string($name_or_array)) {
                if (in_array($name_or_array, $filter, true) !== false) {
                    $options[$name_or_array] = CFGP_Options::sanitize($value);
                }
            }
        }

        // Return on the bad data
        if (empty($options)) {
            return false;
        }

        // Save new options
        if (CFGP_NETWORK_ADMIN) {
            update_site_option(CFGP_NAME . '-rest', $options, false);
        } else {
            update_option(CFGP_NAME . '-rest', $options, false);
        }

        // Save to cache
        CFGP_Cache::set(self::settings_cache_key(), $options);

        return apply_filters('cfgp/rest/set', $options, CFGP_Defaults::REST, $name_or_array, $value);
    }

    /**
     * Sanitize string or array
     * This functionality do automatization for the certain type of data expected in this plugin
     *
     * @pharam   (string|array)   $str
     *
     * @return (string|array) sanitized options
     */
    public static function sanitize($str)
    {
        if (is_array($str)) {
            $data = [];

            foreach ($str as $key => $obj) {
                $data[$key] = CFGP_Options::sanitize($obj);
            }

            return $data;
        } else {
            if (is_numeric($str)) {
                if (intval($str) == $str) {
                    $str = intval($str);
                } elseif (floatval($str) == $str) {
                    $str = floatval($str);
                } else {
                    $str = sanitize_text_field($str);
                }
            } elseif (is_bool($str)) {
                $str = $str ? true : false;
            } elseif (!is_bool($str) && in_array(strtolower($str), ['true','false'], true)) {
                $str = (strtolower($str) == 'true');
            } else {
                $str = html_entity_decode($str);

                if (preg_match('/<\/?[a-z][\s\S]*>/i', $str)) {
                    $str = wp_kses(($str ?? ''), wp_kses_allowed_html('post'));
                } else {
                    $str = sanitize_text_field($str);
                }
            }
        }

        return $str;
    }

    /*
     * Check is database table exists
     * @verson    1.0.0
    */
    public static function table_exists($dry = false)
    {
        static $cache = [];
        global $wpdb;
        $table = $wpdb->cfgp_rest_access_token;
        if ($dry || !isset($cache[$table])) {
            // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching -- Check the plugin-owned token table before querying or installing it.
            $cache[$table] = $wpdb->get_var($wpdb->prepare('SHOW TABLES LIKE %s', $wpdb->esc_like($table))) === $table;
        }

        return $cache[$table];
    }

    /*
     * Install missing tables
     * @verson    1.0.0
    */
    public static function table_install()
    {
        if (!self::table_exists(true)) {
            global $wpdb;

            // Include important library
            if (!function_exists('dbDelta')) {
                require_once ABSPATH . DIRECTORY_SEPARATOR . 'wp-admin' . DIRECTORY_SEPARATOR . 'includes' . DIRECTORY_SEPARATOR . 'upgrade.php';
            }

            // Install table
            $charset_collate = $wpdb->get_charset_collate();
            dbDelta("
			CREATE TABLE {$wpdb->cfgp_rest_access_token} (
				ID bigint(20) NOT NULL AUTO_INCREMENT,
				`secret_key` varchar(45) NOT NULL,
				`token` varchar(65) NOT NULL,
				`app_name` varchar(255) NOT NULL,
				`app_name_original` varchar(255) NOT NULL,
				`date_created` timestamp NOT NULL DEFAULT current_timestamp(),
				`active` int(1) NOT NULL DEFAULT 1,
				`lookup` bigint(32) NOT NULL DEFAULT 1,
				PRIMARY KEY (ID),
				UNIQUE KEY `token` (`token`),
				UNIQUE KEY `app_name` (`app_name`),
				KEY `secret_key` (`secret_key`)
			) {$charset_collate}
			");
        }
    }

    ################################### END ASSETS AREA ###################################

    /*
     * Instance
     * @verson    1.0.0
     */
    public static function instance()
    {
        $class    = self::class;
        $instance = CFGP_Cache::get($class);

        if (!$instance) {
            $instance = CFGP_Cache::set($class, new self());
        }

        return $instance;
    }
}
endif;
