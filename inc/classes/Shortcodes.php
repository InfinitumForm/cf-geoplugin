<?php
/**
 * Shortcodes
 *
 * @link          http://infinitumform.com/
 * @since         8.0.0
 *
 * @package       cf-geoplugin
 *
 * @author        Ivijan-Stefan Stipic
 *
 * @version       3.0.0
 */
// Prevent direct access.
if (!defined('WPINC')) {
    exit;
}

if (!defined('ABSPATH')) {
    exit;
}

/**
 * Shortcodes
 */
if (!class_exists('CFGP_Shortcodes', false)) : class CFGP_Shortcodes extends CFGP_Global
{
    public function __construct()
    {
        // Standard shortcode
        $this->add_shortcode('cfgeo', 'cf_geoplugin');
        $this->add_shortcode('cfgeo_flag', 'generate_flag');

        // Deprecated shortcodes
        if (defined('CFGP_ALLOW_DEPRECATED_METHODS') && CFGP_ALLOW_DEPRECATED_METHODS) {
            $this->add_shortcode('cf_geo', 'cf_geoplugin');
            $this->add_shortcode('cf_geo_flag', 'generate_flag');
        }

        // Google Map shortcode
        if (CFGP_Options::get('enable_gmap', 0)) {
            // Official Google Map Shortcode
            $this->add_shortcode('cfgeo_map', 'google_map');

            // Deprecated shortcode
            if (defined('CFGP_ALLOW_DEPRECATED_METHODS') && CFGP_ALLOW_DEPRECATED_METHODS) {
                $this->add_shortcode('cf_geo_map', 'google_map');
            }
        }

        // Geo Banner
        if (CFGP_Options::get('enable_banner', 0)) {
            // Official Geo Banner Shortcode
            $this->add_shortcode('cfgeo_banner', 'geo_banner');
        }

        // Currency converter
        $this->add_shortcode('cfgeo_converter', 'cfgeo_converter');

        // Full converter shortcode
        $this->add_shortcode('cfgeo_full_converter', 'cfgeo_full_converter');
        $this->add_action('wp_ajax_cfgeo_full_currency_converter', 'ajax__cfgeo_full_currency_converter');
        $this->add_action('wp_ajax_nopriv_cfgeo_full_currency_converter', 'ajax__cfgeo_full_currency_converter');

        // Escape shortcodes
        $this->add_shortcode('escape_shortcode', 'cfgeo_escape_shortcode');

        // IS VAT
        $this->add_shortcode('cfgeo_is_vat', 'is_vat');

        // IS NOT VAT
        $this->add_shortcode('cfgeo_is_not_vat', 'is_not_vat');

        // IN EU
        $this->add_shortcode('cfgeo_in_eu', 'in_eu');

        // NOT IN EU
        $this->add_shortcode('cfgeo_not_in_eu', 'not_in_eu');

        // IN EU
        $this->add_shortcode('cfgeo_is_tor', 'is_tor');

        // NOT IN EU
        $this->add_shortcode('cfgeo_is_not_tor', 'is_not_tor');

        // IS PROXY
        $this->add_shortcode('cfgeo_is_proxy', 'is_proxy');

        // IS NOT PROXY
        $this->add_shortcode('cfgeo_is_not_proxy', 'is_not_proxy');

        // IS MOBILE
        $this->add_shortcode('cfgeo_is_mobile', 'is_mobile');

        // IS NOT MOBILE
        $this->add_shortcode('cfgeo_is_desktop', 'is_desktop');

        // GPS
        $this->add_shortcode('cfgeo_gps', 'cfgeo_gps');

        // Beta shortcodes
        if (CFGP_Options::get('enable_simple_shortcode')) {
            $this->add_action('wp_loaded', 'shortcode_automat_setup');

            $this->add_shortcode('geo', 'cf_geoplugin');
            $this->add_shortcode('country_flag', 'generate_flag');
            $this->add_shortcode('is_vat', 'is_vat');
            $this->add_shortcode('is_not_vat', 'is_not_vat');
            $this->add_shortcode('in_eu', 'in_eu');
            $this->add_shortcode('not_in_eu', 'not_in_eu');
            $this->add_shortcode('is_tor', 'is_tor');
            $this->add_shortcode('is_not_tor', 'is_not_tor');
            $this->add_shortcode('is_proxy', 'is_proxy');
            $this->add_shortcode('is_not_proxy', 'is_not_proxy');
            $this->add_shortcode('is_mobile', 'is_mobile');
            $this->add_shortcode('is_desktop', 'is_desktop');
            $this->add_shortcode('gps', 'cfgeo_gps');
        }

        // AJAX - Fix shortcode cache
        $this->add_action('wp_ajax_cf_geoplugin_shortcode_cache', 'ajax__shortcode_cache');
        $this->add_action('wp_ajax_nopriv_cf_geoplugin_shortcode_cache', 'ajax__shortcode_cache');

        // Forbid cache when shortcode is in use
        if (CFGP_Options::get('enable_cache', 0)) {
            $this->add_action('wp', 'never_cache_shortcode', 1);
        }

        $this->add_shortcode('cfgeo_interactive_world_map', 'interactive_world_map');
    }

    /**
     * If Geo Controller shortcode exists
     *
     * @since      8.3.6
     *
     * @version    1.0.0
     */
    public static function exists()
    {
        static $shortcode_exists = null;

        global $post, $page;

        if (is_null($shortcode_exists)) {
            $shortcode_exists = false;

            if (function_exists('get_the_content')) {
                $all_content = get_the_content();

                if (
                    is_string($all_content)
                    && (
                        strpos($all_content, '[cfgeo') !== false
                        || strpos($all_content, '[cf_geo') !== false
                    )
                ) {
                    $shortcode_exists = true;
                }
            }
        }

        return $shortcode_exists;
    }

    /**
     * Prevent page cache with shortcodes
     *
     * @since      8.3.6
     *
     * @version    1.0.0
     */
    public function never_cache_shortcode()
    {
        if (self::exists()) {
            if (!defined('DONOTCACHEPAGE')) {
                define('DONOTCACHEPAGE', true);
            }

            if (!defined('DONOTROCKETOPTIMIZE')) {
                define('DONOTROCKETOPTIMIZE', true);
            }
        }
    }

    
	/**
	 * Escape shortcode brackets for internal documentation.
	 *
	 * Preserves the original HTML markup, including pre and strong tags.
	 * Documentation examples do not require dynamic AJAX caching.
	 *
	 * @since 7.4.3
	 *
	 * @param array|string $attr    Shortcode attributes.
	 * @param string|null  $content Enclosed shortcode content.
	 * @param string       $tag     Shortcode name.
	 * @return string Escaped shortcode content.
	 */
	public function cfgeo_escape_shortcode( $attr, $content = '', $tag = 'escape_shortcode' ) {
		if ( ! is_string( $content ) || '' === $content ) {
			return '';
		}

		return wp_kses_post( str_replace(
			array( '[', ']' ),
			array( '&#91;', '&#93;' ),
			$content
		) );
	}


    /**
     * Main CF GeoPlugin Shortcode
     *
     * @since      1.0.0
     *
     * @version    7.0.0
    */
    public function cf_geoplugin($atts, $content = '', $tag = 'cfgeo')
    {
        $cache = CFGP_U::is_attribute_exists('cache', $atts);

        if (CFGP_Options::get('enable_cache', 0)) {
            $cache = true;
        }

        if (CFGP_U::is_attribute_exists('no_cache', $atts)) {
            $cache = false;
        }

        if (is_admin()) {
            $cache = false;
        }

        $relative_match = (CFGP_U::is_attribute_exists('relative_match', $atts) ? true : false);

        $array = shortcode_atts([
            'return'  => '',
            'ip'      => false,
            'default' => null,
            'exclude' => false,
            'include' => false,
        ], $atts, $tag);

        if (empty($atts)) {
            $array['return'] = 'ip';
        }

        $return  = $array['return'];
        $ip      = $array['ip'];
        $default = $array['default'] = is_scalar($array['default']) ? wp_kses_post((string) $array['default']) : null;
        $exclude = $array['exclude'];
        $include = $array['include'];
        $array['relative_match'] = $relative_match;

        if ($cache) {
            wp_enqueue_style(CFGP_NAME . '-public');
            wp_enqueue_script(CFGP_NAME . '-public');
        }

        if (!empty($ip)) {
            $CFGEO = self::lookup_shortcode_ip($ip);
        } else {
            $CFGEO = CFGP_U::api(false, CFGP_Defaults::API_RETURN);
        }

        if (!empty($content)) {
            $content = trim($content);

            // Include/ Exclude functionality for the content
            if (!empty($exclude) || !empty($include)) {
                // Include
                if (!empty($include)) {
                    if (CFGP_U::recursive_array_search($include, $CFGEO, $relative_match)) {
                        return self::__cache($tag, do_shortcode($content), (array)$array, $content, $cache);
                    } else {
                        return self::__cache($tag, $default, (array)$array, $content, $cache);
                    }
                }

                // Exclude
                if (!empty($exclude)) {
                    if (CFGP_U::recursive_array_search($exclude, $CFGEO, $relative_match)) {
                        return self::__cache($tag, $default, (array)$array, $content, $cache);
                    } else {
                        return self::__cache($tag, do_shortcode($content), (array)$array, $content, $cache);
                    }
                }
            } else {
                return CFGP_U::fragment_caching(__('CF GEOPLUGIN NOTICE: -Please define "include" or "exclude" attributes inside your shortcode on this shortcode mode.', 'cf-geoplugin'), $cache);
            }
        } else {
            // Include/ Exclude functionality for the geo informations
            if (!empty($exclude) || !empty($include)) {
                // Include
                if (!empty($include)) {
                    if (CFGP_U::recursive_array_search($include, $CFGEO, $relative_match)) {
                        if (isset($CFGEO[$return])) {
                            return self::__cache($tag, self::format_geo_value($return, $CFGEO[$return]), (array)$array, $content, $cache);
                        }
                    }

                    return self::__cache($tag, $default, (array)$array, $content, $cache);
                }

                // Exclude
                if (!empty($exclude)) {
                    if (CFGP_U::recursive_array_search($exclude, $CFGEO, $relative_match)) {
                        return self::__cache($tag, $default, (array)$array, $content, $cache);
                    } else {
                        if (isset($CFGEO[$return])) {
                            return self::__cache($tag, self::format_geo_value($return, $CFGEO[$return]), (array)$array, $content, $cache);
                        } else {
                            return self::__cache($tag, $default, (array)$array, $content, $cache);
                        }
                    }
                }
            }
        }

        // Return geo information
        if (isset($CFGEO[$return])) {
            return self::__cache($tag, self::format_geo_value($return, $CFGEO[$return]), (array)$array, $content, $cache);
        }

        return self::__cache($tag, $default, (array)$array, $content, $cache);
    }

    private static function lookup_shortcode_ip($ip)
    {
        return is_string($ip) ? CFGP_API::lookup($ip) : CFGP_Defaults::API_RETURN;
    }

    private static function format_geo_value($field, $value)
    {
        $value = $value ?? '';
        // Preserve the API's HTML fields. esc_html() preserves existing entities in plain text.
        return in_array($field, ['credit', 'error_message'], true) ? wp_kses_post($value) : esc_html($value);
    }

    /**
     * EXPERIMENTAL Generate Shortcodes by type
     *
     * @since    7.0.0
     */
    public function shortcode_automat_setup($atts = [])
    {
        $CFGEO = CFGP_U::api(false, CFGP_Defaults::API_RETURN);

        if (empty($CFGEO)) {
            return;
        }

        $cache = CFGP_U::is_attribute_exists('cache', $atts);

        if (CFGP_Options::get('enable_cache', 0)) {
            $cache = true;
        }

        if (CFGP_U::is_attribute_exists('no_cache', $atts)) {
            $cache = false;
        }

        if (is_admin()) {
            $cache = false;
        }

        if ($cache) {
            wp_enqueue_style(CFGP_NAME . '-public');
            wp_enqueue_script(CFGP_NAME . '-public');
        }

        $exclude = array_map('trim', explode(',', 'gps,is_vat,is_proxy,is_mobile,is_eu,is_tor,state,continentCode,areaCode,dmaCode,timezoneName,currencySymbol,currencyConverter'));

        $generate = [];

        foreach ($CFGEO as $key => $value) {
            if (in_array($key, $exclude, true) === false) {
                $generate['cfgeo_' . $key] = self::__cache('cfgeo_' . $key, self::format_geo_value($key, $value), $atts, '', $cache);
            }
        }

        $sc = new CFGP_Shortcodes_Automat($generate);
        $sc->generate();
    }

    /**
     * CF Geo Flag Shortcode
     *
     * @since    4.3.0
     */
    public function generate_flag($atts, $content = '', $tag = 'cfgeo_flag')
    {

        $cache = CFGP_U::is_attribute_exists('cache', $atts);

        if (CFGP_Options::get('enable_cache', 0)) {
            $cache = true;
        }

        if (CFGP_U::is_attribute_exists('no_cache', $atts)) {
            $cache = false;
        }

        if (is_admin()) {
            $cache = false;
        }

        $relative_match = (CFGP_U::is_attribute_exists('relative_match', $atts) ? true : false);

        wp_enqueue_style(CFGP_NAME . '-flag');

        if ($cache) {
            wp_enqueue_style(CFGP_NAME . '-public');
            wp_enqueue_script(CFGP_NAME . '-public');
        }

        $img_format = (CFGP_U::is_attribute_exists('img', $atts) || CFGP_U::is_attribute_exists('image', $atts) ? true : false);

        $arg = shortcode_atts([
            'size'    => '128',
            'type'    => 0,
            'ip'      => false,
            'id'      => false,
            'css'     => false,
            'class'   => false,
            'country' => CFGP_U::api('country_code'),
            'exclude' => false,
            'include' => false,
        ], $atts, $tag);

        if ($img_format && $cache) {
            $arg = array_merge($arg, ['img']);
        }

        $exclude = $arg['exclude'];
        $include = $arg['include'];
        $ip = $arg['ip'];

        if (!empty($ip)) {
            $CFGEO = self::lookup_shortcode_ip($ip);
            if (!isset($atts['country']) && !empty($CFGEO['country_code'])) {
                $arg['country'] = $CFGEO['country_code'];
            }
        } else {
            $CFGEO = CFGP_U::api(false, CFGP_Defaults::API_RETURN);
        }

        if (!empty($exclude) || !empty($include)) {
            if (!empty($include)) {
                if (!CFGP_U::recursive_array_search($include, $CFGEO, $relative_match)) {
                    return self::__cache($tag, '', (array)$arg, '', $cache);
                }
            }

            if (!empty($exclude)) {
                if (CFGP_U::recursive_array_search($exclude, $CFGEO, $relative_match)) {
                    return self::__cache($tag, '', (array)$arg, '', $cache);
                }
            }
        }

        if (empty($arg['id'])) {
            $id = 'cf-geo-flag-' . CFGP_U::generate_token(10);
        } else {
            $id = $arg['id'];
        }

        if (strpos($arg['size'], '%') !== false || strpos($arg['size'], 'in') !== false || strpos($arg['size'], 'pt') !== false || strpos($arg['size'], 'em') !== false) {
            $size = $arg['size'];
        } else {
            $size = str_replace('px', '', $arg['size']).'px';
        }

        if ((int)$arg['type'] > 0) {
            $type = ' flag-icon-squared';
        } else {
            $type = '';
        }

        $flag = trim(strtolower($arg['country']));

        if ($img_format === true) {
            if (strpos($arg['css'], 'max-width') === false) {
                $arg['css'] .= ' max-width:'.$size;
            }
        } else {
            if (strpos($arg['css'], 'font-size') === false) {
                $arg['css'] .= ' font-size:'.$size;
            }
        }

        if (!empty($arg['css'])) {
            $css = null;

            $ss   = [];
            $csss = array_map('trim', explode(';', $arg['css']));

            foreach ($csss as $val) {
                if (!empty($val)) {
                    $val = array_map('trim', explode(':', $val));

                    if (isset($val[1])) {
                        $ss[$val[0]] = $val[1];
                    }
                }
            }

            if (count($ss) > 0) {
                $scss = [];

                foreach ($ss as $key => $val) {
                    $scss[] = sprintf('%s:%s', $key, $val);
                }
                $css = join(';', $scss);
            }

        } else {
            $css = '';
        }

        if (!empty($arg['class'])) {
            $classes = explode(' ', $arg['class']);
            $cc      = [];

            foreach ($classes as $val) {
                if (!empty($val)) {
                    $cc[] = $val;
                }
            }

            if (count($cc) > 0) {
                $class = ' '.join(' ', $cc);
            } else {
                $class = '';
            }
        } else {
            $class = '';
        }

        if ($img_format === true) {
            $address = $CFGEO['address'];

            if (file_exists(CFGP_ROOT.'/assets/flags/4x3/'.$flag.'.svg')) {
                return self::__cache(
                    $tag,
                    wp_kses(
                        sprintf(
                            '<img src="%s" alt="%s" title="%s" style="max-width:%s !important;%s" class="flag-icon-img%s" id="%s">',
                            esc_url(esc_attr(CFGP_ASSETS.'/flags/4x3/' . $flag . '.svg')),
                            esc_attr($address),
                            esc_attr($address),
                            esc_attr($size),
                            esc_attr($css),
                            esc_attr($class),
                            esc_attr($id)
                        ),
                        [
                            'img' => [
                                'src'   => true,
                                'alt'   => true,
                                'title' => true,
                                'style' => true,
                                'class' => true,
                                'id'    => true,
                            ],
                        ]
                    ),
                    (array)$arg,
                    '',
                    $cache
                );
            } else {
                return self::__cache($tag, '', (array)$arg, '', $cache);
            }
        } else {
            return self::__cache(
                $tag,
                wp_kses(
                    sprintf(
                        '<span class="flag-icon flag-icon-%s%s" id="%s"%s></span>',
                        esc_attr($flag.$type),
                        esc_attr($class),
                        esc_attr($id),
                        (!empty($css) ? ' style="'.esc_attr($css).'"' : '')
                    ),
                    [
                        'span' => [
                            'class' => true,
                            'id'    => true,
                            'style' => true,
                        ],
                    ]
                ),
                (array)$arg,
                '',
                $cache
            );
        }
    }

    /**
     * Geo Banner Shortcode
     *
     * @since		7.0.0
     */
    public function geo_banner($setup, $cont = '', $tag = 'cfgeo_banner')
    {
        global $wpdb;

        // Cache control
        $cache = CFGP_U::is_attribute_exists('cache', $setup);

        if (CFGP_Options::get('enable_cache', 0)) {
            $cache = true;
        }

        if (CFGP_U::is_attribute_exists('no_cache', $setup)) {
            $cache = false;
        }

        if (is_admin()) {
            $cache = false;
        }

        if ($cache) {
            wp_enqueue_style(CFGP_NAME . '-public');
            wp_enqueue_script(CFGP_NAME . '-public');
        }

        // Exact controls
        $exact = true;

        if (CFGP_U::is_attribute_exists('relative', $setup)) {
            $exact = false;
        }

        if (CFGP_U::is_attribute_exists('any', $setup)) {
            $exact = false;
        }

        if (CFGP_U::is_attribute_exists('exact', $setup)) {
            $exact = true;
        }

        $ID = CFGP_U::generate_token(16); // Let's made this realy hard

        // Generate a unique transient ID
        $transient_id = null;

        if ($cache) {
            $transient_id = CFGP_U::hash(serialize([
                'cfgeo_banner', $setup, $cont, get_the_ID(),
            ]), 'sha256');
        }

        $setup = shortcode_atts([
            'id'             => -1,
            'posts_per_page' => 1,
            'class'          => '',
        ], $setup, $tag);

        // Stop if ID is not good
        if (!(intval($setup['id']) > 0)) {
            return $cont;
        } else {
            $setup['id'] = absint($setup['id']);
        }

        // Set transient
        if ($cache && !empty($transient_id) && !CFGP_DB_Cache::get('cfgp-' . $transient_id)) {
            CFGP_DB_Cache::set(
                'cfgp-' . $transient_id,
                array_merge(
                    $setup,
                    [
                        'content' => $cont,
                        'hash'    => $transient_id,
                        'key'     => CFGP_U::CACHE_KEY(),
                    ]
                ),
                DAY_IN_SECONDS * 7
            );
        }

        // Get defaults
        if (empty($cont)) {
            $banner_default = get_post_meta($setup['id'], 'cfgp-banner-default', true);

            if (!$banner_default) {
                $banner_default = get_post_meta($setup['id'], CFGP_METABOX . 'banner_default', true);
            }

            if ($banner_default) {
                $cont = $banner_default;
            }
        }

        $class     = sanitize_html_class($setup['class']);
        $classes   = (empty($class) ? [] : array_map('trim', explode(' ', $class)));
        $classes[] = 'cf-geoplugin-banner';

        if ($cache != false) {
            $classes[] = 'cache';
        }

        $posts_per_page = absint($setup['posts_per_page']);

        $country     = CFGP_U::api('country_code');
        $country_sql = '%"' . $wpdb->esc_like(esc_sql($country)) . '"%';

        $region     = CFGP_U::api('region');
        $region_sql = '%"' . $wpdb->esc_like(esc_sql(sanitize_title(CFGP_U::transliterate($region)))) . '"%';

        $city     = CFGP_U::api('city');
        $city_sql = '%"' . $wpdb->esc_like(esc_sql(sanitize_title(CFGP_U::transliterate($city)))) . '"%';

        // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching -- Direct prepared post lookup is intentional for shortcode banner resolution against postmeta geo conditions.
        $post = $wpdb->get_row($wpdb->prepare(
            "
SELECT
    `banner`.`ID`,
    `banner`.`post_title`,
    `banner`.`post_content`
FROM
    `{$wpdb->posts}` AS `banner`
LEFT JOIN
    `{$wpdb->postmeta}` AS `c` 
    ON `c`.`post_id` = `banner`.`ID` 
    AND `c`.`meta_key` = 'cfgp-banner-location-country'
LEFT JOIN
    `{$wpdb->postmeta}` AS `r` 
    ON `r`.`post_id` = `banner`.`ID` 
    AND `r`.`meta_key` = 'cfgp-banner-location-region'
LEFT JOIN
    `{$wpdb->postmeta}` AS `s` 
    ON `s`.`post_id` = `banner`.`ID` 
    AND `s`.`meta_key` = 'cfgp-banner-location-city'
WHERE
    `banner`.`ID` = %d
    AND `banner`.`post_type` = 'cf-geoplugin-banner'
    AND `post_status` = 'publish' AND `banner`.`post_password` = ''
    AND (
        `c`.`meta_value` LIKE %s OR `c`.`meta_value` IS NULL
    )
    AND (
        `r`.`meta_value` LIKE %s OR `r`.`meta_value` IS NULL
    )
    AND (
        `s`.`meta_value` LIKE %s OR `s`.`meta_value` IS NULL
    )
LIMIT 1
		",
            absint($setup['id']),
            $country_sql,
            $region_sql,
            $city_sql
        ));

        // Let's list it
        $save = null;

        if ($post && CFGP_Geo_Banner::legacy_rules_match($post->ID, $country, $region, $city)) {
            $post->post_content = do_shortcode($post->post_content);
            $post->post_content = CFGP_U::the_content($post->post_content);

            $save = '<div id="cf-geoplugin-banner-' . esc_attr($post->ID) . '" class="' . esc_attr(join(' ', get_post_class($classes, $post->ID)) . ' cf-geoplugin-banner-' . esc_attr($post->ID)) . '"'

                . ($cache ? ' data-id="' . esc_attr($setup['id']) . '"' : '')
                . ($cache ? ' data-nonce="' . esc_attr($transient_id) . '"' : '')

            . '>' . wp_kses_post($post->post_content) . '</div>';
        }

        // Return banner
        if (!empty($save)) {
            return CFGP_U::fragment_caching($save, $cache);
        }

        // Format defaults
        if (!empty($cont)) {
            $cont = do_shortcode($cont);
            $cont = CFGP_U::the_content($cont);
        }

        // Return defaults
        return CFGP_U::fragment_caching(
            '<div id="cf-geoplugin-banner-' . esc_attr($setup['id']) . '" class="' . esc_attr(join(' ', get_post_class($classes, $setup['id'])) . ' cf-geoplugin-banner-' . esc_attr($setup['id'])).'"'

                . ($cache ? ' data-id="' . esc_attr($setup['id']) . '"' : '')
                . ($cache ? ' data-nonce="' . esc_attr($transient_id) . '"' : '')

            . '>' . wp_kses_post($cont) . '</div>',
            $cache
        );
    }

    /**
     * Google Map Shortcode
     *
     * @since		7.0.0
     */
    public function google_map($atts, $content = '', $tag = 'cfgeo_map')
    {
        $cache = CFGP_U::is_attribute_exists('cache', $atts);

        if (CFGP_Options::get('enable_cache', 0)) {
            $cache = true;
        }

        if (CFGP_U::is_attribute_exists('no_cache', $atts)) {
            $cache = false;
        }

        if (is_admin()) {
            $cache = false;
        }

        $att = (object)shortcode_atts([
            'latitude'  => CFGP_Options::get('map_latitude', CFGP_U::api('latitude')),
            'longitude' => CFGP_Options::get('map_longitude', CFGP_U::api('longitude')),
            'lat'       => '',
            'lng'       => '',

            'zoom'   => CFGP_Options::get('map_zoom'),
            'width'  => CFGP_Options::get('map_width'),
            'height' => CFGP_Options::get('map_height'),

            'scrollwheel'       => CFGP_Options::get('map_scrollwheel'),
            'navigationControl' => CFGP_Options::get('map_navigationControl'),
            'mapTypeControl'    => CFGP_Options::get('map_mapTypeControl'),
            'scaleControl'      => CFGP_Options::get('map_scaleControl'),
            'draggable'         => CFGP_Options::get('map_draggable'),

            'infoMaxWidth' => CFGP_Options::get('map_infoMaxWidth'),

            'title'   => CFGP_U::api('address'),
            'address' => '',
            'pointer' => '',
            'locations' => '',
        ], $atts, $tag);

        $content = trim((string) ($content ?? ''));

        $attributes   = [];
        $attributes[] = 'data-zoom="'.esc_attr($att->zoom).'"';
        $attributes[] = 'data-draggable="'.esc_attr($att->draggable).'"';
        $attributes[] = 'data-scaleControl="'.esc_attr($att->scaleControl).'"';
        $attributes[] = 'data-mapTypeControl="'.esc_attr($att->mapTypeControl).'"';
        $attributes[] = 'data-navigationControl="'.esc_attr($att->navigationControl).'"';
        $attributes[] = 'data-scrollwheel="'.esc_attr($att->scrollwheel).'"';
        $attributes[] = 'data-lat="'.esc_attr(!empty($att->lat) ? $att->lat : $att->latitude).'"';
        $attributes[] = 'data-lng="'.esc_attr(!empty($att->lng) ? $att->lng : $att->longitude).'"';

        if (!empty($att->title)) {
            $attributes[] = 'data-title="'.esc_attr($att->title).'"';
        }

        if (!empty($att->address)) {
            $attributes[] = 'data-address="'.esc_attr($att->address).'"';
        }

        if (!empty($att->pointer)) {
            $attributes[] = 'data-pointer="'.esc_attr($att->pointer).'"';
        }

        if (!empty($content)) {
            $attributes[] = 'data-infoMaxWidth="'.esc_attr($att->infoMaxWidth).'"';
        }

        if (!empty($att->locations)) {
            $attributes[] = 'data-locations="'.esc_attr($att->locations).'"';
        }

        $this->add_action('wp_footer', 'google_map_shortcode_script');
        $this->add_action('admin_footer', 'google_map_shortcode_script');

        return CFGP_U::fragment_caching('<div class="CF_GeoPlugin_Google_Map_Shortcode" style="width:'.esc_attr($att->width).'; height:'.esc_attr($att->height).'" '.join(' ', $attributes).'>'.wp_kses_post(do_shortcode($content)).'</div>', $cache);
    }

    /**
     * Get the Google Maps JavaScript API key.
     *
     * The fallback keeps maps working on sites that still retain the pre-8.0.0
     * option array and have not yet migrated its map_api_key value.
     *
     * @return string
     */
    private function google_map_api_key()
    {
        $api_key = trim((string) CFGP_Options::get('map_api_key', ''));

        if ($api_key !== '') {
            return $api_key;
        }

        $legacy_options = CFGP_NETWORK_ADMIN
            ? get_site_option('cf_geoplugin', [])
            : get_option('cf_geoplugin', []);

        if (is_array($legacy_options) && isset($legacy_options['map_api_key'])) {
            return trim((string) $legacy_options['map_api_key']);
        }

        return '';
    }

    /*
    * GOOGLE MAP SCRIPT - SHORTCODE PART
    * @author Ivijan-Stefan Stipic
    **/
    public function google_map_shortcode_script()
    {
        $api_key = $this->google_map_api_key();
        ?>
	<script>
	/* <![CDATA[ */
	/**
	* GOOGLE MAP SCRIPT
	* @author Ivijan-Stefan Stipic
	**/
	function CF_GeoPlugin_Google_Map_Shortcode()
	{
		// init
		var MAP = {
				init : [],
				marker : [],
				infoWindow : []
			},
			initMaps = document.getElementsByClassName('CF_GeoPlugin_Google_Map_Shortcode'), i, e;

		for(i=0; i<initMaps.length; i++)
		{
			// Main initializations for the map and the setup
			var init = initMaps[i],
				content = (initMaps[i].innerHTML!='' ? initMaps[i].innerHTML : false),
				classes = initMaps[i].className,
				target = {
					lat: (typeof init.dataset.lat != 'undefined' ? parseFloat(init.dataset.lat) : 0.0),
					lng: (typeof init.dataset.lng != 'undefined' ? parseFloat(init.dataset.lng) : 0.0)
				},
				options = {
					center: target,
					mapTypeId: google.maps.MapTypeId.ROADMAP
				};
			
			// Empty div before map is builded
			if(content)
			{
				initMaps[i].innerHTML = '';
			}
			
			// Add active statemant to map
			initMaps[i].className = classes.concat(' active');
			
			// Collect all "data-" attributes
			for(option in init.dataset)
			{
				if(['zoom', 'draggable', 'scrollwheel', 'navigationControl', 'mapTypeControl', 'scaleControl'].indexOf(option) > -1)
				{
					if(parseInt(init.dataset[option]) == init.dataset[option]){
						if('zoom' == option)
							options[option] = parseInt(init.dataset[option]);
						else
							options[option] = (parseInt(init.dataset[option]) === 1 ? true : false);
					} else if(parseFloat(init.dataset[option]) == init.dataset[option]){
						options[option] = parseFloat(init.dataset[option]);
					} else {
						options[option] = init.dataset[option];
					}
				}
			}

			// Build and call Google Map
			MAP.init[i] = new google.maps.Map(init, options);
			
			// Add multi locations
			if(typeof init.dataset.locations != 'undefined'){
				var getLocations = init.dataset.locations.split('|'), a, collectLocations=[];
				if(getLocations){
					for(a = 0; a < getLocations.length; a++){
						var cp = getLocations[a].split(',');

						collectLocations[a] = [cp[0], parseFloat(cp[1]), parseFloat(cp[2])];
					}
				}
			}

			// Initialize markers and other informations
			var markerOptions = {
				position: target,
				map: MAP.init[i],
				animation: google.maps.Animation.DROP
			};
			
			// Put custom pointer
			if(typeof init.dataset.pointer != 'undefined'){
				markerOptions.icon = {
					url : init.dataset.pointer,
					labelOrigin: new google.maps.Point(20, 50),
					size: new google.maps.Size(40, 40),
					origin: new google.maps.Point(0, 0),
					anchor: new google.maps.Point(20, 40),
					class : "cf-geoplugin-google-map-icon"
				};
			}
			
			// Put custom title
			if(typeof init.dataset.title != 'undefined'){
				markerOptions.title = init.dataset.title;
			}
			// Set address
			if(typeof init.dataset.address != 'undefined'){
				markerOptions.label = {
					color : '#cc0000',
					fontWeight: 'bold',
					text : init.dataset.address,
					class : "cf-geoplugin-google-map-labels"
				};
			}

			// Create marker
			MAP.marker[i]= new google.maps.Marker(markerOptions);

			// Open popup if data exists
			if(content)
			{
				MAP.infoWindow[i]= new google.maps.InfoWindow({
					content: content,
					maxWidth: init.dataset.infoMaxWidth
				});
			}
		}
		
		// Let's collect all and put into addListener for the actions
		for(e = 0; e < MAP.infoWindow.length; e++)
		{
			(function(index) {
				MAP.marker[index].addListener("click", function() {
					MAP.infoWindow[index].open(MAP.init[index], MAP.marker[index]);
				});
			})(e);
		}
	}

	(function(position, callback){
		
		if( typeof google != 'undefined' )
		{
			if(typeof callback == 'function') {
				callback(google,{});
			}
		}
		else
		{
			var url = <?php echo wp_json_encode(esc_url_raw(CFGP_Defaults::API['googleapis_map']) . '/api/js?key=' . rawurlencode($api_key), JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT); ?>,
				head = document.getElementsByTagName('head')[0],
				script = document.createElement("script");
			
			position = position || 0;
			
			script.src = url + (typeof CF_GeoPlugin_Google_Map_GeoTag != 'undefined' ? '&libraries=places' : ''); /* One of the Gutenberg BUG fixing */
			script.type = 'text/javascript';
			script.charset = 'UTF-8';
			script.async = true;
			script.defer = true;
			head.appendChild(script);
			head.insertBefore(script,head.childNodes[position]);		
			script.onload = function(){
				if(typeof callback == 'function') {
					callback(google, script);
				}
			};
			script.onerror = function(){
				if(typeof callback == 'function') {
					callback(undefined, script);
				}
			};
		}
	}(0, function($this){
		if( typeof $this != 'undefined' ){
			$this.maps.event.addDomListener(window, 'load', CF_GeoPlugin_Google_Map_Shortcode);
			/* One of the Gutenberg BUG fixing */
			if(typeof CF_GeoPlugin_Google_Map_GeoTag != 'undefined') $this.maps.event.addDomListener(window, 'load', CF_GeoPlugin_Google_Map_GeoTag);
		}
	}));
	/* ]]> */
	</script>
	<?php }

    /**
     * Converter shortcode
     *
     * @since 7.4.0
     */
    public function cfgeo_converter($atts, $content = '', $tag = 'cfgeo_converter')
    {
        if (empty($content)) {
            return '';
        }

        if (CFGP_U::api('currency_converter', 0) == 0) {
            return $content;
        }

        $atts = shortcode_atts(
            [
                'from'      => (CFGP_Options::get('base_currency') ? strtoupper(CFGP_Options::get('base_currency')) : 'USD'),
                'to'        => (CFGP_U::api('currency') ? strtoupper(CFGP_U::api('currency')) : 'USD'),
                'align'     => 'R',
                'separator' => '',
                'no-symbol' => 0,
                'auto'      => 0,
            ],
            $atts,
            $tag
        );
        $symbols     = CFGP_Defaults::CURRENCY_SYMBOL;
        $find_symbol = preg_replace('%([^a-zA-Z]+)%i', '', $content);

        $from = strtoupper($atts['from']);

        if (!empty($find_symbol)) {
            $find_symbol = strtoupper($find_symbol);

            if (isset($symbols[ $find_symbol ])) {
                $from = strtoupper($find_symbol);
            }
        }

        $to = strtoupper($atts['to']);

        $atts['align'] = strtoupper($atts['align']);

        if (!isset($symbols[ $from ]) || !isset($symbols[ $to ])) {
            return $content;
        }

        if (function_exists('mb_convert_encoding')) {
            $symbol_from = mb_convert_encoding($symbols[ $from ], 'UTF-8');
            $symbol_to   = mb_convert_encoding($symbols[ $to ], 'UTF-8');
        } else {
            $symbol_from = CFGP_U::mb_convert_encoding($symbols[ $from ]);
            $symbol_to   = CFGP_U::mb_convert_encoding($symbols[ $to ]);
        }
        $content = filter_var($content, FILTER_SANITIZE_NUMBER_FLOAT, FILTER_FLAG_ALLOW_FRACTION);

        if ($from === $to) {
            return CFGP_U::generate_converter_output($content, $symbol_to, $atts['align'], $atts['separator']);
        }

        if (CFGP_Options::get('base_currency') && CFGP_U::api('currency') && CFGP_U::api('currency_converter') && strtoupper(CFGP_Options::get('base_currency')) == $from && CFGP_U::api('currency') == $to) {
            if (preg_match('/([0-9\.\,]+)/i', $content, $match)) {
                $match[0]           = strtr($match[0], ',', '.');
                $amount             = floatval($match[0]);
                $currency_converter = CFGP_U::api('currency_converter');

                if (empty($currency_converter) || !is_numeric($currency_converter)) {
                    $content = number_format($content, 2);

                    if ($atts['no-symbol'] == 1) {
                        return CFGP_U::generate_converter_output($content, '', $atts['align'], $atts['separator']);
                    }

                    return CFGP_U::generate_converter_output(
                        $content,
                        $symbols[CFGP_U::api('base_currency')],
                        $atts['align'],
                        $atts['separator']
                    );
                }

                $total = number_format(($currency_converter * $amount), 2);

                if ($atts['no-symbol'] == 1) {
                    return esc_html($total);
                }

                return CFGP_U::generate_converter_output($total, $symbol_to, $atts['align'], $atts['separator']);
            } else {
                $content = number_format($content, 2);

                if ($atts['no-symbol'] == 1) {
                    return CFGP_U::generate_converter_output($content, '', $atts['align'], $atts['separator']);
                }

                return CFGP_U::generate_converter_output(
                    $content,
                    $symbols[CFGP_U::api('base_currency')],
                    $atts['align'],
                    $atts['separator']
                );
            }
        } else {
            $api_params = [
                'referer' => CFGP_U::get_host(true),
            ];
            $api_url = CFGP_Defaults::API[(CFGP_Options::get('enable_ssl', 0) ? 'ssl_' : '')
                . 'converter']."/{$from}/{$to}/{$content}";

            $result = CFGP_U::api_request($api_url, $api_params);

            if (!$result) {
                $result = CFGP_U::api_request(CFGP_Defaults::falback_api_endpoints($api_url), $api_params);
            }

            if (
                (isset($result['error']) && $result['error'] == true)
                || (!isset($result['return']) || $result['return'] == false)
            ) {
                return CFGP_U::generate_converter_output($content, $symbol_from, $atts['align'], $atts['separator']);
            }

            if (!isset($result['to_amount']) || empty($result['to_amount'])) {
                if ($atts['no-symbol'] == 1) {
                    return esc_html($result['to_amount']);
                }

                return CFGP_U::generate_converter_output($content, $symbol_from, $atts['align'], $atts['separator']);
            }

            if ($atts['no-symbol'] == 1) {
                return esc_html($result['to_amount']);
            }

            return CFGP_U::generate_converter_output(
                $result['to_amount'],
                $symbol_to,
                $atts['align'],
                $atts['separator']
            );
        }
    }

    /**
     * Full converter shortcode
     *
     * @since 7.4.2
     */
    public function cfgeo_full_converter($atts, $content = '', $tag = 'cfgeo_full_converter')
    {
        wp_enqueue_style(CFGP_NAME . '-public-cc');
        wp_enqueue_script(CFGP_NAME . '-public-cc');

        $currency_symbols = CFGP_Defaults::CURRENCY_SYMBOL;

        $CFGEO = CFGP_U::api(false, CFGP_Defaults::API_RETURN);

        $instance = shortcode_atts(
            [
                'title'        => __('Currency converter', 'cf-geoplugin'),
                'before_title' => '',
                'after_title'  => '',
                'amount'       => 1,
                'from'         => __('From', 'cf-geoplugin'),
                'to'           => __('To', 'cf-geoplugin'),
                'convert'      => __('Convert', 'cf-geoplugin'),
            ],
            $atts,
            'cfgeo_full_converter'
        );
        ?>
		<div class="cfgp-container-fluid">
			<div class="cfgp-currency-converter-card">
				<div class="cfgp-currency-converter-card-body">
					<?php
                        $title = isset($instance['title']) && !empty($instance['title']) ? esc_html($instance['title']) : '';
        echo wp_kses_post(html_entity_decode($instance['before_title']));
        echo wp_kses_post(sprintf('%s', apply_filters('widget_title', $title)));
        echo wp_kses_post(html_entity_decode($instance['after_title']));
        ?>
					<div class="cfgp-row">
						<div class="cfgp-col-12">
						<form action="<?php esc_html(admin_url('admin-ajax.php?action=cfgeo_full_currency_converter')); ?>" class="cfgp-currency-form" method="post" autocomplete="off">
							<div class="form-group cfgp-form-group cfgp-form-group-amount">
								<?php
                        $label_amount = sprintf('%s-%s', 'cfgp-currency-amount', CFGP_U::generate_token(5));
        $amount                       = (isset($instance['amount']) && !empty($instance['amount'])) ? esc_html($instance['amount']) : esc_html__('Amount', 'cf-geoplugin');
        ?>
								<label class="form-label cfgp-form-label" for="<?php echo esc_attr($label_amount); ?>"><?php echo esc_html($amount) ?></label>
								<input type="text" name="cfgp_currency_amount" class="form-control cfgp-form-control" id="<?php echo esc_attr($label_amount); ?>" placeholder="<?php echo esc_attr($amount); ?>" autocomplete="off">
							</div>
							
							<?php $label_from = sprintf('%s-%s', 'cfgp-currency-from', CFGP_U::generate_token(5)); ?>
							<div class="form-group cfgp-form-group cfgp-form-group-from">
								<label class="form-label cfgp-form-label" for="<?php echo esc_attr($label_from); ?>"><?php echo (isset($instance['from']) && !empty($instance['from'])) ? esc_html($instance['from']) : esc_html__('From', 'cf-geoplugin'); ?></label>
								<select name="cfgp_currency_from" class="form-control cfgp-form-control cfgp-custom-select cfgp-col-10 cfgp-currency-from" id="<?php echo esc_attr($label_from); ?>" data-show-subtext="true">
									<?php
                foreach ($currency_symbols as $key => $countries) {
                    $selected = '';

                    if (CFGP_Options::get('base_currency') == $key) {
                        $selected = ' selected';
                    }

                    $symbol = '';

                    if (isset($currency_symbols[ $key ]) && !empty($currency_symbols[ $key ])) {
                        $symbol = sprintf('- %s', $currency_symbols[ $key ]);
                    }
                    printf(
                        '<option value="%s" %s>%s %s</option>',
                        esc_attr($key),
                        esc_attr($selected),
                        esc_html($key),
                        esc_html($symbol)
                    );
                }
        ?>
								</select>
							</div>
	
							<?php $label_to = sprintf('%s-%s', 'cfgp-currency-to', CFGP_U::generate_token(5)); ?>
							<div class="form-group cfgp-form-group cfgp-form-group-to">
								<label class="form-label cfgp-form-label" for="<?php echo esc_attr($label_to); ?>"><?php echo (isset($instance['to']) && !empty($instance['to'])) ? esc_html($instance['to']) : esc_html__('To', 'cf-geoplugin'); ?></label>
								<select name="cfgp_currency_to" class="form-control cfgp-form-control cfgp-custom-select cfgp-col-10 cfgp-currency-to" id="<?php echo esc_attr($label_to); ?>" data-show-subtext="true">
									<?php
            foreach ($currency_symbols as $key => $countries) {
                $selected = '';

                if (isset($CFGEO['currency']) && $CFGEO['currency'] == $key) {
                    $selected = ' selected';
                }

                $symbol = '';

                if (isset($currency_symbols[ $key ]) && !empty($currency_symbols[ $key ])) {
                    $symbol = sprintf('- %s', $currency_symbols[ $key ]);
                }
                printf(
                    '<option value="%s" %s>%s %s</option>',
                    esc_attr($key),
                    esc_attr($selected),
                    esc_html($key),
                    esc_html($symbol)
                );
            }
        ?>
								</select>
							</div>
							<div class="cfgp-form-group cfgp-form-group-result">
								<p class="cfgp-currency-converted"></p>
							</div>
							<div class="cfgp-form-group cfgp-form-group-submit">
								<button type="submit" class="button submit cfgp-btn cfgp-btn-calculate"><?php echo esc_html($instance['convert']); ?></button>
								<button type="button" class="button submit cfgp-btn cfgp-exchange-currency">&#8646;</button> 
							</div>
                            <?php wp_nonce_field('cfgeo_full_currency_converter', 'cfgeo_currency_converter_nonce__'); ?>
						</form>
						</div>
					</div>
				</div>
			</div>
		</div>
		<?php
    }

    /**
     * Ajax call for currency conversion
     */
    public function ajax__cfgeo_full_currency_converter()
    {
        $nonce = isset($_REQUEST['cfgeo_currency_converter_nonce__']) ? sanitize_text_field(wp_unslash($_REQUEST['cfgeo_currency_converter_nonce__'])) : '';

        if (!$nonce || !wp_verify_nonce($nonce, 'cfgeo_full_currency_converter')) {
            $this->show_conversion_card_message('error_direct');
            wp_die();
        }

        $amount = filter_var(sanitize_text_field(wp_unslash($_REQUEST['cfgp_currency_amount'] ?? '')), FILTER_SANITIZE_NUMBER_FLOAT, FILTER_FLAG_ALLOW_FRACTION);

        if (empty($amount)) {
            $this->show_conversion_card_message('error_user');
            wp_die();
        }

        $amount     = str_replace('-', '', $amount);
        $api_params = [
            'referer' => CFGP_U::get_host(true),
        ];
        $from    = strtoupper(sanitize_text_field(wp_unslash($_REQUEST['cfgp_currency_from'] ?? '')));
        $to      = strtoupper(sanitize_text_field(wp_unslash($_REQUEST['cfgp_currency_to'] ?? '')));
        $api_url = CFGP_Defaults::API[(CFGP_Options::get('enable_ssl', 0) ? 'ssl_' : '') . 'converter'].'/'.$from.'/'.$to.'/'.$amount;

        $result = CFGP_U::api_request($api_url, $api_params);

        if (!$result) {
            $result = CFGP_U::api_request(CFGP_Defaults::falback_api_endpoints($api_url), $api_params);
        }

        if (isset($result['return'])) {
            if ($result['return'] == false) {
                $this->show_conversion_card_message('error_api');
            } else {
                $this->show_conversion_card_message('success', $result);
            }
        } else {
            $this->show_conversion_card_message('error_api');
        }
        exit;
    }

    /**
     * Show conversion card message
     */
    public function show_conversion_card_message($message_type, $result = [])
    {
        $class = 'cfgp-error';
        switch ($message_type) {
            case 'error_direct':
                $message = '<b>' . esc_html__('Direct access is forbidden!', 'cf-geoplugin') . '</b>';
                break;
            case 'error_user':
                $message = '<b>' . esc_html__('Please enter valid decimal or integer format.', 'cf-geoplugin') . '</b>';
                break;
            case 'error_api':
                $message = '<b>' . esc_html__('Sorry currently we are not able to do conversion. Please try again later.', 'cf-geoplugin') . '</b>';
                break;
            case 'success':
                $class = 'cfgp-success';

                if (!isset($result['from_amount']) || empty($result['from_amount'])) {
                    $result['from_amount'] = '1';
                    $result['to_amount']   = '1';
                }

                if (!isset($result['to_amount']) || empty($result['to_amount'])) {
                    $result['from_amount'] = '1';
                    $result['to_amount']   = '1';
                }

                if (!isset($result['from_name']) || empty($result['from_name'])) {
                    $result['from_name'] = esc_html__('Undefined', 'cf-geoplugin');
                }

                if (!isset($result['to_name']) || empty($result['to_name'])) {
                    $result['to_name'] = esc_html__('Undefined', 'cf-geoplugin');
                };

                if (!isset($result['from_code']) || empty($result['from_code'])) {
                    $result['from_code'] = 'X';
                }

                if (!isset($result['to_code']) || empty($result['to_code'])) {
                    $result['to_code'] = 'X';
                }

                $message = sprintf(
                    '<p class="cfgp-currency-results-amount"><span class="cfgp-currency-results-amount-current">%s %s</span><span class="cfgp-currency-results-amount-separator"> = </span><span class="cfgp-currency-results-amount-converted">%s %s</span></p><p class="cfgp-currency-results-info">%s &rarr; %s</p>',
                    esc_html($result['from_amount']),
                    esc_html($result['from_code']),
                    esc_html($result['to_amount']),
                    esc_html($result['to_code']),
                    esc_html($result['from_name']),
                    esc_html($result['to_name'])
                );
                break;
            default:
                $message = '<b>' . esc_html__('Sorry currently we are not able to do conversion. Please try again later.', 'cf-geoplugin') . '</b>';
                break;
        }
        ?>
		<div class="cfgp-card <?php echo esc_attr($class); ?>">
			<div class="cfgp-card-body">
				<p class="cfgp-card-text"><?php echo wp_kses_post($message ?? ''); ?></p>
			</div>
		</div>
		<?php
    }

    // IS PROXY
    public function is_proxy($attr, $content = '', $tag = 'cfgeo_is_proxy')
    {

        $cache = CFGP_U::is_attribute_exists('cache', $attr);

        if (CFGP_U::is_attribute_exists('no_cache', $attr)) {
            $cache = false;
        }
        $relative_match = (CFGP_U::is_attribute_exists('relative_match', $attr) ? true : false);

        $array = shortcode_atts([
            'ip'      => false,
            'default' => null,
            'exclude' => false,
            'include' => false,
        ], $attr, $tag);

        $ip      = $array['ip'];
        $default = $array['default'] = is_scalar($array['default']) ? wp_kses_post((string) $array['default']) : null;
        $exclude = $array['exclude'];
        $include = $array['include'];
        $array['relative_match'] = $relative_match;

        if (!empty($ip)) {
            $CFGEO = self::lookup_shortcode_ip($ip);
        } else {
            $CFGEO = CFGP_U::api(false, CFGP_Defaults::API_RETURN);
        }

        if (!empty($exclude) || !empty($include)) {
            if (!empty($include)) {
                if (!CFGP_U::recursive_array_search($include, $CFGEO, $relative_match)) {
                    return self::__cache($tag, $default, (array)$array, $content, $cache);
                }
            }

            if (!empty($exclude)) {
                if (CFGP_U::recursive_array_search($exclude, $CFGEO, $relative_match)) {
                    return self::__cache($tag, $default, (array)$array, $content, $cache);
                }
            }
        }

        if (isset($CFGEO['is_proxy']) && $CFGEO['is_proxy']) {
            return self::__cache($tag, $content, (array)$array, $default, $cache);
        }

        return self::__cache($tag, $default, (array)$array, $content, $cache);
    }

    // IS NOT PROXY
    public function is_not_proxy($attr, $content = '', $tag = 'cfgeo_is_not_proxy')
    {

        $cache = CFGP_U::is_attribute_exists('cache', $attr);

        if (CFGP_U::is_attribute_exists('no_cache', $attr)) {
            $cache = false;
        }
        $relative_match = (CFGP_U::is_attribute_exists('relative_match', $attr) ? true : false);

        $array = shortcode_atts([
            'ip'      => false,
            'default' => null,
            'exclude' => false,
            'include' => false,
        ], $attr, $tag);

        $ip      = $array['ip'];
        $default = $array['default'] = is_scalar($array['default']) ? wp_kses_post((string) $array['default']) : null;
        $exclude = $array['exclude'];
        $include = $array['include'];
        $array['relative_match'] = $relative_match;

        if (!empty($ip)) {
            $CFGEO = self::lookup_shortcode_ip($ip);
        } else {
            $CFGEO = CFGP_U::api(false, CFGP_Defaults::API_RETURN);
        }

        if (!empty($exclude) || !empty($include)) {
            if (!empty($include)) {
                if (!CFGP_U::recursive_array_search($include, $CFGEO, $relative_match)) {
                    return self::__cache($tag, $content, (array)$array, $default, $cache);
                }
            }

            if (!empty($exclude)) {
                if (CFGP_U::recursive_array_search($exclude, $CFGEO, $relative_match)) {
                    return self::__cache($tag, $content, (array)$array, $default, $cache);
                }
            }
        }

        if (isset($CFGEO['is_proxy'])) {
            if (!$CFGEO['is_proxy']) {
                return self::__cache($tag, $content, (array)$array, $default, $cache);
            }
        }

        return self::__cache($tag, $default, (array)$array, $content, $cache);
    }

    // IS MOBILE
    public function is_mobile($attr, $content = '', $tag = 'cfgeo_is_mobile')
    {

        $cache = CFGP_U::is_attribute_exists('cache', $attr);

        if (CFGP_U::is_attribute_exists('no_cache', $attr)) {
            $cache = false;
        }
        $relative_match = (CFGP_U::is_attribute_exists('relative_match', $attr) ? true : false);

        $array = shortcode_atts([
            'ip'      => false,
            'default' => null,
            'exclude' => false,
            'include' => false,
        ], $attr, $tag);

        $ip      = $array['ip'];
        $default = $array['default'] = is_scalar($array['default']) ? wp_kses_post((string) $array['default']) : null;
        $exclude = $array['exclude'];
        $include = $array['include'];
        $array['relative_match'] = $relative_match;

        if (!empty($ip)) {
            $CFGEO = self::lookup_shortcode_ip($ip);
        } else {
            $CFGEO = CFGP_U::api(false, CFGP_Defaults::API_RETURN);
        }

        if (!empty($exclude) || !empty($include)) {
            if (!empty($include)) {
                if (!CFGP_U::recursive_array_search($include, $CFGEO, $relative_match)) {
                    return self::__cache($tag, $default, (array)$array, $content, $cache);
                }
            }

            if (!empty($exclude)) {
                if (CFGP_U::recursive_array_search($exclude, $CFGEO, $relative_match)) {
                    return self::__cache($tag, $default, (array)$array, $content, $cache);
                }
            }
        }

        if (isset($CFGEO['is_mobile']) && $CFGEO['is_mobile']) {
            return self::__cache($tag, $content, (array)$array, $default, $cache);
        }

        return self::__cache($tag, $default, (array)$array, $content, $cache);
    }

    // IS NOT MOBILE
    public function is_desktop($attr, $content = '', $tag = 'cfgeo_is_desktop')
    {

        $cache = CFGP_U::is_attribute_exists('cache', $attr);

        if (CFGP_U::is_attribute_exists('no_cache', $attr)) {
            $cache = false;
        }
        $relative_match = (CFGP_U::is_attribute_exists('relative_match', $attr) ? true : false);

        $array = shortcode_atts([
            'ip'      => false,
            'default' => null,
            'exclude' => false,
            'include' => false,
        ], $attr, $tag);

        $ip      = $array['ip'];
        $default = $array['default'] = is_scalar($array['default']) ? wp_kses_post((string) $array['default']) : null;
        $exclude = $array['exclude'];
        $include = $array['include'];
        $array['relative_match'] = $relative_match;

        if (!empty($ip)) {
            $CFGEO = self::lookup_shortcode_ip($ip);
        } else {
            $CFGEO = CFGP_U::api(false, CFGP_Defaults::API_RETURN);
        }

        if (!empty($exclude) || !empty($include)) {
            if (!empty($include)) {
                if (!CFGP_U::recursive_array_search($include, $CFGEO, $relative_match)) {
                    return self::__cache($tag, $content, (array)$array, $default, $cache);
                }
            }

            if (!empty($exclude)) {
                if (CFGP_U::recursive_array_search($exclude, $CFGEO, $relative_match)) {
                    return self::__cache($tag, $content, (array)$array, $default, $cache);
                }
            }
        }

        if (isset($CFGEO['is_mobile'])) {
            if (!$CFGEO['is_mobile']) {
                return self::__cache($tag, $content, (array)$array, $default, $cache);
            }
        }

        return self::__cache($tag, $default, (array)$array, $content, $cache);
    }

    // GPS
    public function cfgeo_gps($attr, $content = '', $tag = 'cfgeo_gps')
    {

        $cache = CFGP_U::is_attribute_exists('cache', $attr);

        if (CFGP_U::is_attribute_exists('no_cache', $attr)) {
            $cache = false;
        }
        $relative_match = (CFGP_U::is_attribute_exists('relative_match', $attr) ? true : false);

        $array = shortcode_atts([
            'ip'      => false,
            'default' => null,
            'exclude' => false,
            'include' => false,
        ], $attr, $tag);

        $ip      = $array['ip'];
        $default = $array['default'] = is_scalar($array['default']) ? wp_kses_post((string) $array['default']) : null;
        $exclude = $array['exclude'];
        $include = $array['include'];
        $array['relative_match'] = $relative_match;

        if (!empty($ip)) {
            $CFGEO = self::lookup_shortcode_ip($ip);
        } else {
            $CFGEO = CFGP_U::api(false, CFGP_Defaults::API_RETURN);
        }

        if (!empty($exclude) || !empty($include)) {
            if (!empty($include)) {
                if (!CFGP_U::recursive_array_search($include, $CFGEO, $relative_match)) {
                    return self::__cache($tag, $default, (array)$array, $content, $cache);
                }
            }

            if (!empty($exclude)) {
                if (CFGP_U::recursive_array_search($exclude, $CFGEO, $relative_match)) {
                    return self::__cache($tag, $default, (array)$array, $content, $cache);
                }
            }
        }

        if (isset($CFGEO['gps']) && $CFGEO['gps']) {
            return self::__cache($tag, $content, (array)$array, $default, $cache);
        }

        return self::__cache($tag, $default, (array)$array, $content, $cache);
    }

    // IN EU
    public function in_eu($attr, $content = '', $tag = 'cfgeo_in_eu')
    {

        $cache = CFGP_U::is_attribute_exists('cache', $attr);

        if (CFGP_U::is_attribute_exists('no_cache', $attr)) {
            $cache = false;
        }
        $relative_match = (CFGP_U::is_attribute_exists('relative_match', $attr) ? true : false);

        $array = shortcode_atts([
            'ip'      => false,
            'default' => null,
            'exclude' => false,
            'include' => false,
        ], $attr, $tag);

        $ip      = $array['ip'];
        $default = $array['default'] = is_scalar($array['default']) ? wp_kses_post((string) $array['default']) : null;
        $exclude = $array['exclude'];
        $include = $array['include'];
        $array['relative_match'] = $relative_match;

        if (!empty($ip)) {
            $CFGEO = self::lookup_shortcode_ip($ip);
        } else {
            $CFGEO = CFGP_U::api(false, CFGP_Defaults::API_RETURN);
        }

        if (!empty($exclude) || !empty($include)) {
            if (!empty($include)) {
                if (!CFGP_U::recursive_array_search($include, $CFGEO, $relative_match)) {
                    return self::__cache($tag, $default, (array)$array, $content, $cache);
                }
            }

            if (!empty($exclude)) {
                if (CFGP_U::recursive_array_search($exclude, $CFGEO, $relative_match)) {
                    return self::__cache($tag, $default, (array)$array, $content, $cache);
                }
            }
        }

        if (isset($CFGEO['is_eu']) && $CFGEO['is_eu']) {
            return self::__cache($tag, $content, (array)$array, $default, $cache);
        }

        return self::__cache($tag, $default, (array)$array, $content, $cache);
    }

    // NOT IN EU
    public function not_in_eu($attr, $content = '', $tag = 'cfgeo_not_in_eu')
    {

        $cache = CFGP_U::is_attribute_exists('cache', $attr);

        if (CFGP_U::is_attribute_exists('no_cache', $attr)) {
            $cache = false;
        }
        $relative_match = (CFGP_U::is_attribute_exists('relative_match', $attr) ? true : false);

        $array = shortcode_atts([
            'ip'      => false,
            'default' => null,
            'exclude' => false,
            'include' => false,
        ], $attr, $tag);

        $ip      = $array['ip'];
        $default = $array['default'] = is_scalar($array['default']) ? wp_kses_post((string) $array['default']) : null;
        $exclude = $array['exclude'];
        $include = $array['include'];
        $array['relative_match'] = $relative_match;

        if (!empty($ip)) {
            $CFGEO = self::lookup_shortcode_ip($ip);
        } else {
            $CFGEO = CFGP_U::api(false, CFGP_Defaults::API_RETURN);
        }

        if (!empty($exclude) || !empty($include)) {
            if (!empty($include)) {
                if (!CFGP_U::recursive_array_search($include, $CFGEO, $relative_match)) {
                    return self::__cache($tag, $content, (array)$array, $default, $cache);
                }
            }

            if (!empty($exclude)) {
                if (CFGP_U::recursive_array_search($exclude, $CFGEO, $relative_match)) {
                    return self::__cache($tag, $content, (array)$array, $default, $cache);
                }
            }
        }

        if (isset($CFGEO['is_eu'])) {
            if (!$CFGEO['is_eu']) {
                return self::__cache($tag, $content, (array)$array, $default, $cache);
            }
        }

        return self::__cache($tag, $default, (array)$array, $content, $cache);
    }

    // IS TOR
    public function is_tor($attr, $content = '', $tag = 'cfgeo_is_tor')
    {

        $cache = CFGP_U::is_attribute_exists('cache', $attr);

        if (CFGP_U::is_attribute_exists('no_cache', $attr)) {
            $cache = false;
        }
        $relative_match = (CFGP_U::is_attribute_exists('relative_match', $attr) ? true : false);

        $array = shortcode_atts([
            'ip'      => false,
            'default' => null,
            'exclude' => false,
            'include' => false,
        ], $attr, $tag);

        $ip      = $array['ip'];
        $default = $array['default'] = is_scalar($array['default']) ? wp_kses_post((string) $array['default']) : null;
        $exclude = $array['exclude'];
        $include = $array['include'];
        $array['relative_match'] = $relative_match;

        if (!empty($ip)) {
            $CFGEO = self::lookup_shortcode_ip($ip);
        } else {
            $CFGEO = CFGP_U::api(false, CFGP_Defaults::API_RETURN);
        }

        if (!empty($exclude) || !empty($include)) {
            if (!empty($include)) {
                if (!CFGP_U::recursive_array_search($include, $CFGEO, $relative_match)) {
                    return self::__cache($tag, $default, (array)$array, $content, $cache);
                }
            }

            if (!empty($exclude)) {
                if (CFGP_U::recursive_array_search($exclude, $CFGEO, $relative_match)) {
                    return self::__cache($tag, $default, (array)$array, $content, $cache);
                }
            }
        }

        if (isset($CFGEO['is_tor']) && $CFGEO['is_tor']) {
            return self::__cache($tag, $content, (array)$array, $default, $cache);
        }

        return self::__cache($tag, $default, (array)$array, $content, $cache);
    }

    // IS NOT TOR
    public function is_not_tor($attr, $content = '', $tag = 'cfgeo_is_not_tor')
    {

        $cache = CFGP_U::is_attribute_exists('cache', $attr);

        if (CFGP_U::is_attribute_exists('no_cache', $attr)) {
            $cache = false;
        }
        $relative_match = (CFGP_U::is_attribute_exists('relative_match', $attr) ? true : false);

        $array = shortcode_atts([
            'ip'      => false,
            'default' => null,
            'exclude' => false,
            'include' => false,
        ], $attr, $tag);

        $ip      = $array['ip'];
        $default = $array['default'] = is_scalar($array['default']) ? wp_kses_post((string) $array['default']) : null;
        $exclude = $array['exclude'];
        $include = $array['include'];
        $array['relative_match'] = $relative_match;

        if (!empty($ip)) {
            $CFGEO = self::lookup_shortcode_ip($ip);
        } else {
            $CFGEO = CFGP_U::api(false, CFGP_Defaults::API_RETURN);
        }

        if (!empty($exclude) || !empty($include)) {
            if (!empty($include)) {
                if (!CFGP_U::recursive_array_search($include, $CFGEO, $relative_match)) {
                    return self::__cache($tag, $content, (array)$array, $default, $cache);
                }
            }

            if (!empty($exclude)) {
                if (CFGP_U::recursive_array_search($exclude, $CFGEO, $relative_match)) {
                    return self::__cache($tag, $content, (array)$array, $default, $cache);
                }
            }
        }

        if (isset($CFGEO['is_tor'])) {
            if (!$CFGEO['is_tor']) {
                return self::__cache($tag, $content, (array)$array, $default, $cache);
            }
        }

        return self::__cache($tag, $default, (array)$array, $content, $cache);
    }

    // IS VAT
    public function is_vat($attr, $content = '', $tag = 'cfgeo_is_vat')
    {

        $cache = CFGP_U::is_attribute_exists('cache', $attr);

        if (CFGP_U::is_attribute_exists('no_cache', $attr)) {
            $cache = false;
        }
        $relative_match = (CFGP_U::is_attribute_exists('relative_match', $attr) ? true : false);

        $array = shortcode_atts([
            'ip'      => false,
            'default' => null,
            'exclude' => false,
            'include' => false,
        ], $attr, $tag);

        $ip      = $array['ip'];
        $default = $array['default'] = is_scalar($array['default']) ? wp_kses_post((string) $array['default']) : null;
        $exclude = $array['exclude'];
        $include = $array['include'];
        $array['relative_match'] = $relative_match;

        if (!empty($ip)) {
            $CFGEO = self::lookup_shortcode_ip($ip);
        } else {
            $CFGEO = CFGP_U::api(false, CFGP_Defaults::API_RETURN);
        }

        if (!empty($exclude) || !empty($include)) {
            if (!empty($include)) {
                if (!CFGP_U::recursive_array_search($include, $CFGEO, $relative_match)) {
                    return self::__cache($tag, $default, (array)$array, $content, $cache);
                }
            }

            if (!empty($exclude)) {
                if (CFGP_U::recursive_array_search($exclude, $CFGEO, $relative_match)) {
                    return self::__cache($tag, $default, (array)$array, $content, $cache);
                }
            }
        }

        if (isset($CFGEO['is_vat']) && $CFGEO['is_vat']) {
            return self::__cache($tag, $content, (array)$array, $default, $cache);
        }

        return self::__cache($tag, $default, (array)$array, $content, $cache);
    }

    // IS NOT VAT
    public function is_not_vat($attr, $content = '', $tag = 'cfgeo_is_not_vat')
    {

        $cache = CFGP_U::is_attribute_exists('cache', $attr);

        if (CFGP_U::is_attribute_exists('no_cache', $attr)) {
            $cache = false;
        }
        $relative_match = (CFGP_U::is_attribute_exists('relative_match', $attr) ? true : false);

        $array = shortcode_atts([
            'ip'      => false,
            'default' => null,
            'exclude' => false,
            'include' => false,
        ], $attr, $tag);

        $ip      = $array['ip'];
        $default = $array['default'] = is_scalar($array['default']) ? wp_kses_post((string) $array['default']) : null;
        $exclude = $array['exclude'];
        $include = $array['include'];
        $array['relative_match'] = $relative_match;

        if (!empty($ip)) {
            $CFGEO = self::lookup_shortcode_ip($ip);
        } else {
            $CFGEO = CFGP_U::api(false, CFGP_Defaults::API_RETURN);
        }

        if (!empty($exclude) || !empty($include)) {
            if (!empty($include)) {
                if (!CFGP_U::recursive_array_search($include, $CFGEO, $relative_match)) {
                    return self::__cache($tag, $content, (array)$array, $default, $cache);
                }
            }

            if (!empty($exclude)) {
                if (CFGP_U::recursive_array_search($exclude, $CFGEO, $relative_match)) {
                    return self::__cache($tag, $content, (array)$array, $default, $cache);
                }
            }
        }

        if (isset($CFGEO['is_vat']) && !$CFGEO['is_vat']) {
            return self::__cache($tag, $content, (array)$array, $default, $cache);
        }

        return self::__cache($tag, $default, (array)$array, $content, $cache);
    }

    /* Content wrapper DEPRECATED */
    private static function __wrap($content, $cache = false, $shortcode = true)
    {
        if ($cache) {
            if ($shortcode === true) {
                $str = do_shortcode($content);
            } else {
                $str = $content;
            }

            return CFGP_U::fragment_caching($str, $cache);
        } else {
            if ($shortcode === true) {
                return do_shortcode($content);
            } else {
                return $content;
            }
        }
    }

    /** Render an authorized conditional cache entry for the current visitor. */
    public static function cached_conditional($shortcode, $options, $content, $default)
    {
        $method = preg_replace('/^cfgeo_/', '', $shortcode);
        if ($method === 'gps') {
            $method = 'cfgeo_gps';
        }
        if (!in_array($method, ['is_proxy', 'is_not_proxy', 'is_mobile', 'is_desktop', 'cfgeo_gps',
            'in_eu', 'not_in_eu', 'is_tor', 'is_not_tor', 'is_vat', 'is_not_vat'], true)) {
            return null;
        }
        global $shortcode_tags;
        $callback = $shortcode_tags[$shortcode] ?? null;
        if (!is_array($options) || !is_array($callback) || !($callback[0] instanceof self) || $callback[1] !== $method) {
            return '';
        }
        // Older entries store the selected branch first and the alternate second.
        $fallback = wp_kses_post((string) ($options['default'] ?? ''));
        $body = $content === $fallback ? $default : $content;
        $options['default'] = $fallback;
        $options['no_cache'] = true;
        $output = call_user_func($callback, $options, $body, $shortcode);
        return wp_kses_post(CFGP_U::render_public_shortcodes((string) $output));
    }

    private static function __cache($shortcode, $content, $options = [], $default = '', $cache = false)
    {
        // If no caching is enabled, return the original content
        if (!$cache) {
            return $content;
        }

        // Prevent shortcodes to be cached
        if (in_array(str_replace([
            'cfgeo_',
            'cfgp_',
            'geo_',
        ], '', $shortcode), apply_filters('cfgp/shortcodes/cache/exclude', [
            'request_url',
            'timestamp_readable',
            'timestamp',
            'current_time',
            'current_date',
            'currency_converter',
            'runtime',
            'status',
            'timezone_offset',
            'timezone',
            'available_lookup',
            'limit',
            'official_url',
            'credit',
            'version',
            'error_message',
            'error',
            'gps',
            'latitude',
            'longitude',
            'browser',
            'browser_version',
            'platform',
        ], $shortcode, $content, $options), true) !== false) {
            return $content;
        }

        // Sanitize the shortcode to ensure it's safe for use
        $shortcode = esc_attr($shortcode);
        $shortcode = trim($shortcode);

        // If options are an array, filter out any empty values
        if (is_array($options)) {
            $options = array_filter($options, static function ($value) {
                return $value !== null && $value !== false && $value !== '';
            });
        }

        // Generate a unique transient ID based on the shortcode, options, and post ID
        $transient_id = CFGP_U::hash(serialize(['cfgeo_' . $shortcode, $options, (string) ($content ?? ''), $default, get_the_ID()]), 'whirlpool');

        // Store transient with content, default values, and shortcode for 1 year
        if (!CFGP_DB_Cache::get('cfgp-' . $transient_id)) {
            CFGP_DB_Cache::set('cfgp-' . $transient_id, [
                'content'   => $content,
                'default'   => $default,
                'shortcode' => $shortcode,
                'options'   => $options,
                'post_id'   => get_the_ID(),
                'hash'      => $transient_id, // for validation
                'key'       => CFGP_U::CACHE_KEY(), // secret plugin key
            ], DAY_IN_SECONDS);
        }

        // Return HTML that includes the shortcode and nonce
        return sprintf(
            '<span class="cf-geoplugin-shortcode cf-geoplugin-shortcode-%1$s cache" data-type="%1$s" data-nonce="%2$s">%3$s</span>',
            esc_attr($shortcode),
            esc_attr($transient_id),
            wp_kses_post($content)
        );
    }

    /**
     * Fix cache for the shortcode
     *
     * @since 7.4.0
     */
    public function ajax__shortcode_cache()
    {
        header('Cache-Control: private, no-store');

        $transient_id = sanitize_text_field(CFGP_U::request_string('nonce'));
        $type         = sanitize_text_field(CFGP_U::request_string('type'));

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
                wp_send_json_error('false', 403);
                exit;
            }

            // If shortcode and transient do not match
            if ($hash !== $transient_id || $shortcode !== $type) {
                header_remove('Cache-Control');
                wp_send_json_error('false', 400);
                exit;
            }

            $conditional = self::cached_conditional($shortcode, $options, $content, $default);
            if ($conditional !== null) {
                wp_send_json_success($conditional);
                exit;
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

            wp_send_json_success($output);
            exit;
        }

        header_remove('Cache-Control');
        wp_send_json_error('false', 400);
        exit;
    }

    /**
     * Geo Controller Interactive World Map
     *
     * @since      8.3.6
     *
     * @version    1.0.0
     */
    public function interactive_world_map($atts, $content = '', $tag = 'cfgeo_interactive_world_map')
    {
        $country_code = strtolower(CFGP_U::api('country_code'));

        $settings = shortcode_atts([
            'id'              => null,
            'map'             => 'world',
            'border'          => null,
            'color'           => null,
            'width'           => null,
            'height'          => null,
            'backgroundColor' => null,
            'antarctica'      => null,
            'labels'          => 'true',
            'littleRedBook'   => null,
            'countries'       => $country_code,
        ], $atts, $tag);

        if (empty($settings['id'])) {
            $id = 'cfgeo-interactive-map-' . CFGP_U::generate_token(10);
        } else {
            $id = $settings['id'];
        }

        $settings['countries'] = explode(',', $settings['countries']);
        $settings['countries'] = array_map('sanitize_text_field', $settings['countries']);
        $settings['countries'] = array_filter($settings['countries']);
        $settings['countries'] = array_map('strtolower', $settings['countries']);

        wp_enqueue_script(CFGP_NAME . '-maps');

        $allowed_attr = [
            'map',
            'customMap',
            'territories',
            'antarctica',
            'color',
            'border',
            'align',
            'backgroundColor',
            'borderWidth',
            'height',
            'width',
            'hoverColor',
            'hoverBorder',
            'littleRedBook',
            'hideCountries',
            'individualCountrySettings',
            'labels',
            'colorSelected',
        ];

        $countries = CFGP_Library::get_countries();

        
add_action('wp_footer', function () use ($id, $settings, $allowed_attr, $countries) {
    $map_settings = [];

    foreach ($settings as $key => $value) {
        if (null === $value || !in_array($key, $allowed_attr, true)) {
            continue;
        }

        if (is_string($value) && in_array($value, ['true', 'false'], true)) {
            $map_settings[$key] = ('true' === $value);
        } elseif (is_numeric($value)) {
            $map_settings[$key] = 0 + $value;
        } else {
            $map_settings[$key] = $value;
        }
    }

    $map_settings['individualCountrySettings'] = array_map(
        static function ($country_obj) use ($countries) {
            $parts = explode(':', $country_obj, 2);
            $country = $parts[0];

            $entry = [
                'name'  => $country,
                'label' => $countries[$country] ?? '',
            ];

            if (!empty($parts[1])) {
                $entry['color'] = $parts[1];
            }

            return $entry;
        },
        $settings['countries']
    );

    $flags = JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT;

    $options_json = wp_json_encode($map_settings, $flags);
    $selector_json = wp_json_encode('#' . $id, $flags);

    if (false === $options_json || false === $selector_json) {
        return;
    }
    $script = sprintf(
        ';(function($) {
            $(%1$s).cfgeoMap("create", %2$s, function() {
                if (window.cfgeo && typeof window.cfgeo.interactive_map === "function") {
                    window.cfgeo.interactive_map($(%1$s));
                }
            });
        }(jQuery || window.jQuery));',
        $selector_json,
        $options_json
    );
    wp_print_inline_script_tag($script);
}, 999);

        ob_start(); ?><div id="<?php echo esc_attr($id); ?>"></div><?php

        $js = '';

        if (ob_get_level()) {
            $js = ob_get_contents();
            ob_end_clean();
        }

        return $js;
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
