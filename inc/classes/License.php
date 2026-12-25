<?php
/**
 * License control
 *
 * @link          http://infinitumform.com/
 * @since         8.0.0
 *
 * @package       cf-geoplugin
 *
 * @author        Ivijan-Stefan Stipic
 *
 * @version       2.0.1
 */
// Prevent direct access.
if (!defined('WPINC')) {
    exit;
}

if (!defined('ABSPATH')) {
    exit;
}

if (!class_exists('CFGP_License')) :
    class CFGP_License extends CFGP_Global
    {
        private static $activated = null;
        private static $expired = null;
        private static $expire_dates = [];

        /*
         * License names
         */
        public static function name($sku = false)
        {
            $license_names = [
                CFGP_Defaults::BASIC_LICENSE         => __('UNLIMITED Basic License (1 month)', 'cf-geoplugin'),
                CFGP_Defaults::PERSONAL_LICENSE      => __('UNLIMITED Personal License (1 year)', 'cf-geoplugin'),
                CFGP_Defaults::PERSONAL_LICENSE_4Y   => __('UNLIMITED Personal License (4 years)', 'cf-geoplugin'),
                CFGP_Defaults::FREELANCER_LICENSE    => __('UNLIMITED Freelancer License (1 year)', 'cf-geoplugin'),
                CFGP_Defaults::FREELANCER_LICENSE_4Y => __('UNLIMITED Freelancer License (4 years)', 'cf-geoplugin'),
                CFGP_Defaults::BUSINESS_LICENSE      => __('UNLIMITED Business License (1 year)', 'cf-geoplugin'),
                CFGP_Defaults::BUSINESS_LICENSE_4Y   => __('UNLIMITED Business License (4 years)', 'cf-geoplugin'),
                CFGP_Defaults::LIFETIME_LICENSE      => __('UNLIMITED Lifetime License', 'cf-geoplugin'),
            ];

            if (defined('CFGP_DEV_MODE') && CFGP_DEV_MODE) {
                $license_names[CFGP_Defaults::DEVELOPER_LICENSE] = __('UNLIMITED Developer License', 'cf-geoplugin');
            }

            $license_names = apply_filters('cfgp/license/names', $license_names);

            if ($sku) {
                if (isset($license_names[$sku])) {
                    return apply_filters('cfgp/license/name', $license_names[$sku]);
                } else {
                    return false;
                }
            }

            return $license_names;
        }

        /*
         * Get product informations
         */
        public static function get_product_data()
        {
            $connected = CFGP_U::service_connected();
            $response = $connected ? self::validate_product_catalog(CFGP_DB_Cache::get('cfgp-get-product-data')) : [];

            if (!$response && $connected && is_admin() && current_user_can('manage_options')
                && isset($_GET['page']) && CFGP_U::request_string('page') === 'cf-geoplugin-activate') {
                $catalog = CFGP_U::curl_get(CFGP_STORE . '/wp-admin/admin-ajax.php?action=cfgp_get_product_data', '', [], false);
                if (is_array($catalog) && ($catalog['error'] ?? null) === false) {
                    $response = self::validate_product_catalog($catalog['products'] ?? null);
                }
                if ($response) {
                    CFGP_DB_Cache::set('cfgp-get-product-data', $response, DAY_IN_SECONDS);
                }
            }

            if (empty($response)) {
                $response = self::get_static_product_data();
            }

            // Developer License
            if (defined('CFGP_DEV_MODE') && CFGP_DEV_MODE) {
                $response = array_merge($response, [
                [
                    'id'    => 1030,
                    'title' => 'Developer License',
                    'slug'  => 'developer-license',
                    'sku'   => 'CFGEODEV',
                    'url'   => 'https://github.com/CreativForm/wordpress-geoplugin',
                    'price' => [
                        'amount'  => 1500,
                        'regular' => 1500,
                        'sale'    => 0,
                        'date'    => [
                            'sale_from' => null,
                            'sale_to'   => null,
                        ],
                        'currency'        => 'USD',
                        'currency_symbol' => '&#36;',
                    ],

                ]]);
            }

            return empty($response) ? [] : $response;
        }

        /**
         * Check the fields used by the subscription screen before rendering or caching.
         */
        private static function validate_product_catalog($products)
        {
            if (!is_array($products)) {
                return [];
            }

            $ordered = array_fill_keys([
                CFGP_Defaults::BASIC_LICENSE,
                CFGP_Defaults::PERSONAL_LICENSE,
                CFGP_Defaults::PERSONAL_LICENSE_4Y,
                CFGP_Defaults::FREELANCER_LICENSE,
                CFGP_Defaults::FREELANCER_LICENSE_4Y,
                CFGP_Defaults::BUSINESS_LICENSE,
                CFGP_Defaults::BUSINESS_LICENSE_4Y,
                CFGP_Defaults::LIFETIME_LICENSE,
                CFGP_Defaults::DEVELOPER_LICENSE,
            ], null);

            foreach ($products as $product) {
                if (!is_array($product) || !is_string($product['sku'] ?? null) || $product['sku'] === ''
                    || !is_string($product['slug'] ?? null) || $product['slug'] === ''
                    || !is_string($product['url'] ?? '') || !is_array($product['price'] ?? null)) {
                    return [];
                }

                $price = $product['price'];
                if (!is_string($price['currency'] ?? null) || $price['currency'] === '') {
                    return [];
                }
                foreach (['amount', 'regular', 'sale'] as $field) {
                    $value = $price[$field] ?? null;
                    if (!is_numeric($value) || !is_finite((float) $value) || $value < 0) {
                        return [];
                    }
                }

                $sku = $product['sku'];
                if (array_key_exists($sku, $ordered) && $ordered[$sku] === null) {
                    $ordered[$sku] = $product;
                }
            }

            return array_values(array_filter($ordered)) ?: $products;
        }

        /*
         * Access level
        */
        public static function level($level = 0)
        {
            $return = 0;

            if ($level == 0) {
                $level = self::get();
            }

            $levels = array_flip([
                0    => 0,
                1    => CFGP_Defaults::BASIC_LICENSE,
                2    => CFGP_Defaults::PERSONAL_LICENSE,
                3    => CFGP_Defaults::PERSONAL_LICENSE_4Y,
                4    => CFGP_Defaults::FREELANCER_LICENSE,
                5    => CFGP_Defaults::FREELANCER_LICENSE_4Y,
                6    => CFGP_Defaults::BUSINESS_LICENSE,
                7    => CFGP_Defaults::BUSINESS_LICENSE_4Y,
                1000 => CFGP_Defaults::LIFETIME_LICENSE,
                3000 => CFGP_Defaults::DEVELOPER_LICENSE,
            ]);

            if (CFGP_U::api('available_lookup') === 'lifetime') {
                return 1000;
            }

            if (is_array($level)) {
                if ($level['status']) {
                    if (isset($levels[$level['sku']])) {
                        $return = $levels[$level['sku']];
                    }
                }
            } else {
                if (isset($levels[$level])) {
                    $return = $levels[$level];
                }
            }

            return $return;
        }

        /**
         * Determine whether an active GeoAPI service subscription is available.
         *
         * Subscription status describes access to the external GeoAPI service and does not
         * restrict locally implemented WordPress functionality.
         *
         * @return bool
         */
        public static function activated()
        {

            if (self::$activated !== null) {
                return self::$activated;
            }

            if (CFGP_Defaults::LIFETIME_LICENSE === self::get('sku')) {
                self::$activated = true;

                return self::$activated;
            }

            if (CFGP_U::api('available_lookup') === 'lifetime') {
                self::$activated = true;

                return self::$activated;
            }

            if (self::requires_renewal()) {
                self::$activated = false;

                return self::$activated;
            }

            foreach (array_keys(CFGP_Defaults::LICENSE) as $license_field) {
                if ($license_field != 'expired' && empty(self::get($license_field))) {
                    self::$activated = false;

                    return self::$activated;
                }
            }

            self::$activated = true;

            return self::$activated;
        }

        /*
         * Is license expired
         * @return  true/false
         */
        public static function expired()
        {
            if (self::$expired === null) {
                $license = self::get();
                $status = $license['status'] ?? null;

                if (CFGP_Defaults::LIFETIME_LICENSE === self::get('sku')) {
                    self::$expired = false;
                } elseif (
                    self::has_activation()
                    && (
                        (int)self::get('expired', 0) === 1
                        || in_array($status, [false, 0, '0', 'expired', 'cancelled', 'refunded', 'revoked'], true)
                    )
                ) {
                    self::$expired = true;
                } else {
                    self::$expired = ((int)self::expire_date('YmdH') < (int)gmdate('YmdH'));
                }
            }

            return self::$expired;
        }

        /*
         * Return expire date in proper format with fix for the 32bit PHP
         */
        public static function expire_date($format = '')
        {
            if (empty($format)) {
                $format = get_option('date_format');
            }

            if (array_key_exists($format, self::$expire_dates)) {
                return self::$expire_dates[$format];
            }

            $generate_date = function ($format) {
                $ex_date = false;

                if (self::get('expire') > 0) {
                    if ((int)self::get('expire') < 0) {
                        $date    = new DateTime(self::get('expire_date'));
                        $ex_date = $date->format($format);
                    } else {
                        $ex_date = gmdate($format, (int)self::get('expire'));
                    }
                }

                return $ex_date;
            };

            self::$expire_dates[$format] = $generate_date($format);

            return self::$expire_dates[$format];
        }

        public static function has_activation()
        {
            $license = self::get();

            return !empty($license['key'])
                && !empty($license['sku'])
                && preg_match('/^\d+$/', (string)($license['id'] ?? ''));
        }

        public static function requires_renewal()
        {
            if (!self::has_activation() || CFGP_Defaults::LIFETIME_LICENSE === self::get('sku')) {
                return false;
            }

            $license = self::get();

            return self::expired()
                || (int)self::get('expired', 0) === 1
                || in_array($license['status'] ?? null, [false, 0, '0', 'expired', 'cancelled', 'refunded', 'revoked'], true);
        }

        /*
         * Print API response errors notice
         */
        public static function print_response_errors()
        {
            $response = CFGP_DB_Cache::get('cfgp-license-response-errors');

            if ($response) {
                $error_label = [
                    'license_key'   => __('License Key', 'cf-geoplugin'),
                    'activation_id' => __('Activation ID', 'cf-geoplugin'),
                    'domain'        => __('Domain', 'cf-geoplugin'),
                    'sku'           => __('SKU', 'cf-geoplugin'),
                    'store_code'    => __('Store Code', 'cf-geoplugin'),
                    'no_connection' => __('No Connection', 'cf-geoplugin'),
                    'api_error'     => __('API Error', 'cf-geoplugin'),
                    'input_field'   => __('Input Field', 'cf-geoplugin'),
                ];
                ob_start(null, 0, PHP_OUTPUT_HANDLER_REMOVABLE); ?>
			
			<?php foreach ($response as $key => $obj): ?>
                <?php if (is_numeric($key)) : $code = self::response_error_code($key); ?>
                    <h3><?php esc_html_e('Licensing Error', 'cf-geoplugin'); ?>: <?php echo wp_kses_post($code['message'] ?? ''); ?></h3>
                    <p><?php echo esc_html($code['info']); ?></p>
                <?php else: ?>
                	<h3><?php esc_html_e('Licensing Error', 'cf-geoplugin'); ?>: <?php echo wp_kses_post($error_label[$key] ?? ''); ?></h3>
                    <ol>
                    <?php foreach ($obj as $message): ?>
                        <li><?php echo wp_kses_post($message ?? ''); ?></li>
                    <?php endforeach; ?>
                    </ol>
                    <?php if ($key == 'license_key'): ?>
                        <p><?php esc_html_e('You must enter a valid license key in order to continue with licensing your plugin installation.', 'cf-geoplugin');?></p>
                        <p><?php esc_html_e('Second reason why this may happen can be that you must choose a valid "License Type". If you purchase a "Personal License" and get a license key, you must enter that license key and choose license type to validate your key. If the key does not match your type you are not able to finish activation.', 'cf-geoplugin');?></p>
                    <?php elseif ($key == 'sku'): ?>
                        <p><?php esc_html_e('One of the reasons why this may happen can be that you must choose a valid "License Type". If you purchase a "Personal License" and get a license key, you must enter that license key and choose license type to validate your key. If the key does not match your type you are not able to finish activation.', 'cf-geoplugin');?></p>
                    <?php endif; ?>
                <?php endif; ?>
			<?php endforeach; ?>
			<?php
                CFGP_DB_Cache::delete('cfgp-license-response-errors');

                $notice = '';

                if (ob_get_level()) {
                    $notice = ob_get_contents();
                    ob_end_clean();
                }

                printf('<div class="notice notice-error is-dismissible">%s</div>', wp_kses_post($notice));
            }

            return;
        }

        /*
         * Print API response success notice
         */
        public static function print_response_success()
        {
            $response = CFGP_DB_Cache::get('cfgp-license-response-success');

            if ($response) {
                $title = CFGP_DB_Cache::get('cfgp-license-response-success-title');
                ob_start(null, 0, PHP_OUTPUT_HANDLER_REMOVABLE); ?>
            <h3><?php echo esc_html($title ?: __('Activation succeeded', 'cf-geoplugin')); ?></h3>
            <p><?php echo wp_kses_post($response ?? ''); ?></p>
			<?php
                CFGP_DB_Cache::delete('cfgp-license-response-success');
                CFGP_DB_Cache::delete('cfgp-license-response-success-title');

                $notice = '';

                if (ob_get_level()) {
                    $notice = ob_get_contents();
                    ob_end_clean();
                }

                printf('<div class="notice notice-success is-dismissible">%s</div>', wp_kses_post($notice));
            }

            return;
        }

        /*
         * Activate plugin
         */
        public static function activate($license_key, $sku)
        {

            if (empty($license_key) || empty($sku)) {
                $input_field_error = [];

                if (empty($sku)) {
                    $input_field_error = array_merge(
                        $input_field_error,
                        [
                        __('You have not selected your license.', 'cf-geoplugin')]
                    );
                }

                if (empty($license_key)) {
                    $input_field_error = array_merge(
                        $input_field_error,
                        [
                        __('License key field is empty.', 'cf-geoplugin')]
                    );
                }
                $input_field_error = array_merge(
                    $input_field_error,
                    [
                    __('Make sure you select the license you purchased and enter the correct license key.', 'cf-geoplugin')]
                );
                CFGP_DB_Cache::delete('cfgp-license-response-success');
                CFGP_DB_Cache::set('cfgp-license-response-errors', [
                    'input_field' => $input_field_error,
                ], DAY_IN_SECONDS);

                return;
            }

            $request_pharams = [
                'license_key' => $license_key,
                'sku'         => $sku,
                'action'      => 'license_key_activate',
            //	'store_code' => CFGP_STORE_CODE,
                'domain' => CFGP_U::api_site_host(),
            ];

            $request_url = CFGP_Defaults::API[(CFGP_Options::get('enable_ssl', 0) ? 'ssl_' : '') . 'authenticate'];

            $response = CFGP_U::api_request(CFGP_Defaults::falback_api_endpoints($request_url), $request_pharams);

            if (empty($response)) {
                CFGP_DB_Cache::delete('cfgp-license-response-success');
                CFGP_DB_Cache::set('cfgp-license-response-errors', [
                    'no_connection' => [
                        __('Unable to connect to server.', 'cf-geoplugin'),
                    ],
                ], DAY_IN_SECONDS);

                return false;
            }

            if (isset($response['error']) && $response['error'] == true) {
                CFGP_DB_Cache::delete('cfgp-license-response-success');

                if (isset($response['errors_raw']) && !empty($response['errors_raw'])) {
                    $response['errors'] = $response['errors_raw'];
                }

                CFGP_DB_Cache::set(
                    'cfgp-license-response-errors',
                    (
                        isset($response['errors']) ? $response['errors'] : [
                            'api_error' => array_merge([
                                $response['message'],
                            ], [
                                __('Make sure you select the license you purchased and enter the correct license key.', 'cf-geoplugin'),
                            ]),
                        ]
                    ),
                    DAY_IN_SECONDS
                );

                return false;
            } else {
                // Clear errors if exists
                CFGP_DB_Cache::delete('cfgp-license-response-errors');
                // Update license
                $update = [
                    'domain'      => $response['domain'] ?? $request_pharams['domain'],
                    'key'         => $response['the_key'],
                    'id'          => $response['activation_id'],
                    'expire'      => $response['expire'],
                    'expire_date' => $response['expire_date'],
                    'url'         => $response['url'],
                    'sku'         => $response['sku'],
                    'expired'     => $response['has_expired'],
                    'status'      => ($response['status'] == 'active'),
                ];

                self::set($update);
                CFGP_DB_Cache::set('cfgp-license-response-success', $response['message'], DAY_IN_SECONDS);
                // Clear special API cache
                CFGP_API::remove_cache();
                CFGP_DB_Cache::flush();

                return true;
            }
        }

        /*
         * Deactivate plugin
         */
        private static function is_expired_deactivation_error($response)
        {
            if (!is_array($response) || empty($response['error'])) {
                return false;
            }

            $expired_messages = [
                'license key has expired',
                'license key provided has expired',
            ];
            $is_expired_message = static function ($message) use ($expired_messages) {
                $message = strtolower(rtrim(trim(wp_strip_all_tags((string)$message)), '.'));

                return in_array($message, $expired_messages, true);
            };

            if (isset($response['message']) && $is_expired_message($response['message'])) {
                return true;
            }

            foreach (['errors_raw', 'errors'] as $error_key) {
                if (empty($response[$error_key]) || !is_array($response[$error_key])) {
                    continue;
                }

                foreach ($response[$error_key] as $key => $messages) {
                    if ((string)$key === '200') {
                        return true;
                    }

                    if ($key !== 'license_key') {
                        continue;
                    }

                    foreach ((array)$messages as $message) {
                        if ($is_expired_message($message)) {
                            return true;
                        }
                    }
                }
            }

            return false;
        }

        public static function deactivate()
        {
            CFGP_DB_Cache::delete('cfgp-license-response-success-title');

            $post_data = [
                'license_key'   => self::get('key'),
                'activation_id' => self::get('id'),
                'sku'           => self::get('sku'),
                'action'        => 'license_key_deactivate',
                'store_code'    => CFGP_STORE_CODE,
                'domain'        => self::get('domain', CFGP_U::api_site_host()),
            ];

            $request_url = CFGP_Defaults::API[(CFGP_Options::get('enable_ssl', 0) ? 'ssl_' : '') . 'authenticate'];

            $response = CFGP_U::api_request($request_url, $post_data);

            if (empty($response)) {
                CFGP_DB_Cache::delete('cfgp-license-response-success');
                CFGP_DB_Cache::set('cfgp-license-response-errors', [
                    'no_connection' => [
                        __('Unable to connect to server.', 'cf-geoplugin'),
                    ],
                ], DAY_IN_SECONDS);

                return false;
            }

            $local_only = self::is_expired_deactivation_error($response);

            if (!empty($response['error']) && !$local_only) {
                CFGP_DB_Cache::delete('cfgp-license-response-success');

                if (!empty($response['errors_raw'])) {
                    $response['errors'] = $response['errors_raw'];
                }

                CFGP_DB_Cache::set(
                    'cfgp-license-response-errors',
                    isset($response['errors']) ? $response['errors'] : [
                        'api_error' => [
                            $response['message'] ?? __('License disconnection failed.', 'cf-geoplugin'),
                        ],
                    ],
                    DAY_IN_SECONDS
                );

                return false;
            }

            // Clear responses if exists
            CFGP_DB_Cache::delete('cfgp-license-response-errors');
            CFGP_DB_Cache::delete('cfgp-license-response-success');
            // Clear license
            self::set(CFGP_Defaults::LICENSE);
            // Clear special API cache
            CFGP_API::remove_cache();
            if (!$local_only) {
                CFGP_DB_Cache::flush();
            }
            CFGP_DB_Cache::set(
                'cfgp-license-response-success-title',
                $local_only
                    ? __('License disconnected locally', 'cf-geoplugin')
                    : __('License disconnected', 'cf-geoplugin'),
                DAY_IN_SECONDS
            );
            CFGP_DB_Cache::set(
                'cfgp-license-response-success',
                $local_only
                    ? __('The expired license was disconnected from this website. The licensing server did not revoke the remote activation because it rejected deactivation for the expired license key.', 'cf-geoplugin')
                    : ($response['message'] ?? __('License successfully disconnected!', 'cf-geoplugin')),
                DAY_IN_SECONDS
            );

            return true;
        }

        /*
         * Get plugin license
         *
         * @pharam   (string)   $name                        If exists, return value for single option, if empty return all options
         * @pharam   (string)   $default                     Default values
         *
         * @return   (array|string|int|bloat|bool)           plugin option/s
         */
        public static function get($name = false, $default = null)
        {
            // Get cache
            $cache_key = self::cache_key();
            $get_option = CFGP_Cache::get($cache_key);

            // If cache is empty, get from the database
            if (!$get_option) {
                $get_option = CFGP_Cache::set(
                    $cache_key,
                    wp_parse_args(
                        (
                            CFGP_NETWORK_ADMIN
                            ? get_site_option(CFGP_NAME . '-license')
                            : get_option(CFGP_NAME . '-license')
                        ),
                        CFGP_Defaults::LICENSE
                    )
                );
            }

            // Search and return
            if ($get_option) {
                if ($name === false) {
                    return apply_filters('cfgp/license/get', $get_option, $default);
                } else {
                    if (isset($get_option[$name])) {
                        // Return values
                        return apply_filters(
                            'cfgp/license/get',
                            (
                                (!empty($get_option[$name]) || $get_option[$name] === 0)
                                ? $get_option[$name]
                                : $default
                            ),
                            $default
                        );
                    }
                }
            }

            // Show default
            return apply_filters('cfgp/license/get', $default, $default);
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
            $previous = $options;

            // Get default keys
            $filter = apply_filters('cfgp/license/set/filter', array_keys(CFGP_Defaults::LICENSE));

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
                $saved = update_site_option(CFGP_NAME . '-license', $options);
            } else {
                $saved = update_option(CFGP_NAME . '-license', $options, true);
            }
            $entitlement = array_flip(['id', 'domain', 'key', 'sku', 'expire', 'expired', 'status']);
            if ($saved && array_intersect_key($previous, $entitlement) !== array_intersect_key($options, $entitlement)) {
                delete_option(CFGP_API_State::OPTION);
            }

            // Save to cache
            CFGP_Cache::set(self::cache_key(), $options);
            self::$activated = null;
            self::$expired = null;
            self::$expire_dates = [];

            return apply_filters('cfgp/license/set', $options, CFGP_Defaults::LICENSE, $name_or_array, $value);
        }

        /*
         * Response code
         */
        private static function cache_key()
        {
            return CFGP_NETWORK_ADMIN ? 'license-network-' . get_current_network_id() : 'license-' . get_current_blog_id();
        }

        private static function response_error_code($key)
        {
            // Error codes
            $error_code = [
                1 => [
                    'message' => __('Invalid code', 'cf-geoplugin'),
                    'info'    => __('Store code provided do not match the one set for the API.', 'cf-geoplugin'),
                ],
                2 => [
                    'message' => __('Invalid license key', 'cf-geoplugin'),
                    'info'    => __('License key provided do not match the license key string format established by the API. (regex validation).', 'cf-geoplugin'),
                ],
                3 => [
                    'message' => __('Invalid license key', 'cf-geoplugin'),
                    'info'    => __('SKU provided do not match the product SKU associated with the license key.', 'cf-geoplugin'),
                ],
                4 => [
                    'message' => __('Invalid license key', 'cf-geoplugin'),
                    'info'    => __('License key provided do not match the license key string format established by the API. (missing dash validation).', 'cf-geoplugin'),
                ],
                5 => [
                    'message' => __('Invalid license key', 'cf-geoplugin'),
                    'info'    => __('License key provided was not found in the database.', 'cf-geoplugin'),
                ],
                100 => [
                    'message' => __('Required', 'cf-geoplugin'),
                    'info'    => __('No SKU was provided in the request.', 'cf-geoplugin'),
                ],
                101 => [
                    'message' => __('Required', 'cf-geoplugin'),
                    'info'    => __('No license key code was provided in the request.', 'cf-geoplugin'),
                ],
                102 => [
                    'message' => __('Required', 'cf-geoplugin'),
                    'info'    => __('No store code was provided in the request.', 'cf-geoplugin'),
                ],
                103 => [
                    'message' => __('Required', 'cf-geoplugin'),
                    'info'    => __('No activation ID was provided in the request.', 'cf-geoplugin'),
                ],
                104 => [
                    'message' => __('Required', 'cf-geoplugin'),
                    'info'    => __('No domain was provided in the request.', 'cf-geoplugin'),
                ],
                200 => [
                    'message' => __('License key has expired', 'cf-geoplugin'),
                    'info'    => __('License key provided has expired.', 'cf-geoplugin'),
                ],
                201 => [
                    'message' => __('License key activation limit reached. Deactivate one of the registered activations to proceed', 'cf-geoplugin'),
                    'info'    => __('License key provided has reached the limit of activations allowed.', 'cf-geoplugin'),
                ],
                202 => [
                    'message' => __('License key domain activation limit reached. Deactivate one or more of the registered activations to proceed', 'cf-geoplugin'),
                    'info'    => __('License key provided has reached the domain limit allowed.', 'cf-geoplugin'),
                ],
                203 => [
                    'message' => __('Invalid activation', 'cf-geoplugin'),
                    'info'    => __('Activation ID provided was not found.', 'cf-geoplugin'),
                ],
            ];

            // Find message by array key (index)
            if (isset($error_code[$key])) {
                return $error_code[$key];
            }

            // Not found
            return [
                'message' => __('Undefined error', 'cf-geoplugin'),
                'info'    => __('This error is not defined and you need to contact the author of the plugin for more information.', 'cf-geoplugin'),
            ];
        }

        /*
         * Static product data if main website fail to send informations
         */
        public static function get_static_product_data()
        {
            return [
                732 => [
                    'id'    => 732,
                    'title' => 'Geolocation Basic Services',
                    'slug'  => 'cf-geo-plugin-basic-license',
                    'sku'   => 'CFGEO1M',
                    'url'   => 'https://wpgeocontroller.com/license/cf-geo-plugin-basic-license',
                    'price' => [
                        'amount'  => 15,
                        'regular' => 20,
                        'sale'    => 15,
                        'date'    => [
                            'sale_from' => null,
                            'sale_to'   => null,
                        ],
                        'currency'        => 'USD',
                        'currency_symbol' => '&#36;',
                    ],
                ],
                586 => [
                    'id'    => 586,
                    'title' => 'Geolocation Personal Services',
                    'slug'  => 'cf-geo-plugin-unlimited-personal-license',
                    'sku'   => 'CFGEOSWL',
                    'url'   => 'https://wpgeocontroller.com/license/cf-geo-plugin-unlimited-personal-license',
                    'price' => [
                        'amount'  => 89,
                        'regular' => 89,
                        'sale'    => 89,
                        'date'    => [
                            'sale_from' => null,
                            'sale_to'   => null,
                        ],
                        'currency'        => 'USD',
                        'currency_symbol' => '&#36;',
                    ],
                ],
                2436 => [
                    'id'    => 2436,
                    'title' => 'Geolocation Personal Services for the 4 Years',
                    'slug'  => 'cf-geo-plugin-unlimited-personal-license-for-the-4-years',
                    'sku'   => CFGP_Defaults::PERSONAL_LICENSE_4Y,
                    'url'   => 'https://wpgeocontroller.com/license/cf-geo-plugin-unlimited-personal-license-for-the-4-years',
                    'price' => [
                        'amount'  => 296,
                        'regular' => 296,
                        'sale'    => 0,
                        'date'    => [
                            'sale_from' => null,
                            'sale_to'   => null,
                        ],
                        'currency'        => 'USD',
                        'currency_symbol' => '&#36;',
                    ],
                ],
                589 => [
                    'id'    => 589,
                    'title' => 'Geolocation Freelancer Services',
                    'slug'  => 'cf-geo-plugin-unlimited-freelancer-license',
                    'sku'   => 'CFGEO3WL',
                    'url'   => 'https://wpgeocontroller.com/license/cf-geo-plugin-unlimited-freelancer-license',
                    'price' => [
                        'amount'  => 132,
                        'regular' => 132,
                        'sale'    => 132,
                        'date'    => [
                            'sale_from' => null,
                            'sale_to'   => null,
                        ],
                        'currency'        => 'USD',
                        'currency_symbol' => '&#36;',
                    ],
                ],
                2435 => [
                    'id'    => 2435,
                    'title' => 'Geolocation Freelancer Services for the 4 Years',
                    'slug'  => 'cf-geo-plugin-unlimited-freelancer-license-for-the-4-years',
                    'sku'   => CFGP_Defaults::FREELANCER_LICENSE_4Y,
                    'url'   => 'https://wpgeocontroller.com/license/cf-geo-plugin-unlimited-freelancer-license-for-the-4-years',
                    'price' => [
                        'amount'  => 396,
                        'regular' => 396,
                        'sale'    => 0,
                        'date'    => [
                            'sale_from' => null,
                            'sale_to'   => null,
                        ],
                        'currency'        => 'USD',
                        'currency_symbol' => '&#36;',
                    ],
                ],
                590 => [
                    'id'    => 590,
                    'title' => 'Geolocation Business Services',
                    'slug'  => 'cf-geo-plugin-unlimited-business-license',
                    'sku'   => 'CFGEODWL',
                    'url'   => 'https://wpgeocontroller.com/license/cf-geo-plugin-unlimited-business-license',
                    'price' => [
                        'amount'  => 349,
                        'regular' => 499,
                        'sale'    => 349,
                        'date'    => [
                            'sale_from' => null,
                            'sale_to'   => null,
                        ],
                        'currency'        => 'USD',
                        'currency_symbol' => '&#36;',
                    ],
                ],
                2434 => [
                    'id'    => 2434,
                    'title' => 'Geolocation Business Services for the 4 years',
                    'slug'  => 'cf-geo-plugin-unlimited-business-license-for-the-4-years',
                    'sku'   => CFGP_Defaults::BUSINESS_LICENSE_4Y,
                    'url'   => 'https://wpgeocontroller.com/license/cf-geo-plugin-unlimited-business-license-for-the-4-years',
                    'price' => [
                        'amount'  => 999,
                        'regular' => 999,
                        'sale'    => 0,
                        'date'    => [
                            'sale_from' => null,
                            'sale_to'   => null,
                        ],
                        'currency'        => 'USD',
                        'currency_symbol' => '&#36;',
                    ],
                ],
                2933 => [
                    'id'    => 2933,
                    'title' => 'Geolocation Lifetime Services',
                    'slug'  => 'geolocation-lifetime-services',
                    'sku'   => 'LIFETIME',
                    'url'   => 'https://wpgeocontroller.com/license/geolocation-lifetime-services',
                    'price' => [
                        'amount'  => 1499,
                        'regular' => 1499,
                        'sale'    => 0,
                        'date'    => [
                            'sale_from' => null,
                            'sale_to'   => null,
                        ],
                        'currency'        => 'USD',
                        'currency_symbol' => '&#36;',
                    ],
                ],
            ];
        }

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
