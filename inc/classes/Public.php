<?php
/**
 * General Public functionality
 *
 * @link          http://infinitumform.com/
 * @since         8.0.0
 *
 * @package       cf-geoplugin
 *
 * @author        Ivijan-Stefan Stipic
 *
 * @version       8.0.0
 */

if (!defined('WPINC')) {
    exit;
}

if (!defined('ABSPATH')) {
    exit;
}

if (!class_exists('CFGP_Public', false)) : class CFGP_Public extends CFGP_Global
{
    private $output_buffer_level = null;

    public function __construct()
    {
        if (CFGP_Options::get('enable_css', 0)) {
            $this->add_action('wp_head', 'css_suppport', 1);
            $this->add_action('admin_head', 'css_suppport', 1);

            $this->add_action('wp_footer', 'css_js_suppport', 900);
            $this->add_action('admin_footer', 'css_js_suppport', 900);

            $this->add_action('wp_ajax_cfgp_display_control_css', [$this, 'get_generated_css']);
            $this->add_action('wp_ajax_nopriv_cfgp_display_control_css', [$this, 'get_generated_css']);
        }

        if (CFGP_Options::get('enable_js', 0)) {
            $this->add_action('wp_head', 'javascript_support', 1);
            $this->add_action('admin_head', 'javascript_support', 1);
        }

        if (is_admin()) {
            return;
        }

        if (CFGP_Options::get('hide_http_referrer_headers', 0)) {
            $this->add_action('wp_head', 'hide_http_referrer_headers', 1);
        }

        $this->add_action('wp_head', 'append_geo_tags', 1);

        $this->add_action('wp_enqueue_scripts', 'enqueue_scripts');

        $this->add_action('template_redirect', 'output_buffer_start', 100);
    }

    /*
     * Enqueue Scripts
     * @verson    1.0.0
     */
    public function enqueue_scripts($page)
    {
        $min = (CFGP_U::dev_mode() ? '' : '.min');
        // Public shortcode style
        wp_register_style(CFGP_NAME . '-public', CFGP_ASSETS . '/css/style-public' . $min . '.css', 1, (string)CFGP_VERSION);
        // Public currency converter shortcode
        wp_register_style(CFGP_NAME . '-public-cc', CFGP_ASSETS . '/css/style-cc' . $min . '.css', 1, (string)CFGP_VERSION);
        // Public Twism Script
        wp_register_script(CFGP_NAME . '-maps', CFGP_ASSETS . '/js/jquery.maps' . $min . '.js', ['jquery'], (string)CFGP_VERSION, true);
        wp_localize_script(CFGP_NAME . '-maps', 'CFGP_MAP', [
            'ajaxurl' => admin_url('admin-ajax.php'),
            'cache'   => (CFGP_Options::get('enable_cache', 0) ? '1' : '0'),
            'maps'    => CFGP_ASSETS . '/maps',
        ]);
        // Public JavaScript for the shortcodes
        wp_register_script(CFGP_NAME . '-public', CFGP_ASSETS . '/js/script-public' . $min . '.js', ['jquery'], (string)CFGP_VERSION, true);
        wp_localize_script(CFGP_NAME . '-public', 'CFGP', [
            'ajaxurl'             => admin_url('admin-ajax.php'),
            'cache'               => (CFGP_Options::get('enable_cache', 0) ? '1' : '0'),
            'cache_shortcode_url' => (CFGP_U::is_rest_enabled() ? get_rest_url(null, 'cf-geoplugin/v1/cache/shortcode/') : null),
            'cache_banner_url'    => (CFGP_U::is_rest_enabled() ? get_rest_url(null, 'cf-geoplugin/v1/cache/banner/') : null),
            'rest_enabled'        => (CFGP_U::is_rest_enabled() ? '1' : '0'),
        ]);
        // Public Shortcode for the currency converter
        wp_register_script(CFGP_NAME . '-public-cc', CFGP_ASSETS . '/js/script-cc' . $min . '.js', ['jquery'], (string)CFGP_VERSION, true);
        wp_localize_script(CFGP_NAME . '-public-cc', 'CFGP_CC', [
            'ajaxurl'     => admin_url('admin-ajax.php'),
            'loading_gif' => apply_filters('cfgp/public/js/loading_image_url', (CFGP_ASSETS . '/images/loading.gif'), (CFGP_ASSETS . '/images/loading.gif')),
        ]);
    }

    /*
     * CSS Plugin support
     * @verson    1.0.1
     */
    public function css_suppport()
    {
        ?>
<!-- <?php esc_html_e('Geo Controller CSS Classes', 'cf-geoplugin'); ?> -->
<style media="all" id="cfgp-display-control-css" data-nonce="<?php echo esc_attr(wp_create_nonce('cfgeo-process-css-cache-ajax')); ?>"><?php $this->get_generated_css(); ?></style>
	<?php }

    /**
     * Return the single source of truth for CSS-backed API properties and controls.
     *
     * @return array
     */
    public static function get_css_parameters()
    {
        /*
         * Add CSS-backed API properties and boolean display controls here.
         * The CSS generator and the admin reference table share this definition.
         */
        return apply_filters('cfgp/public/css/parameters', [
            'properties' => [
                'country',
                'country_code',
                'region',
                'city',
                'continent',
                'continent_code',
                'currency',
                'base_currency',
            ],
            'controls' => [
                'is_tor' => [
                    'show' => 'cfgeo-show-in-tor',
                    'hide' => 'cfgeo-hide-from-tor',
                ],
                'is_vat' => [
                    'show' => 'cfgeo-show-from-vat',
                    'hide' => 'cfgeo-hide-from-vat',
                ],
                'is_mobile' => [
                    'show' => 'cfgeo-show-from-mobile',
                    'hide' => 'cfgeo-hide-from-mobile',
                ],
                'is_proxy' => [
                    'show' => 'cfgeo-show-from-proxy',
                    'hide' => 'cfgeo-hide-from-proxy',
                ],
                'is_spam' => [
                    'show' => 'cfgeo-show-from-spam',
                    'hide' => 'cfgeo-hide-from-spam',
                ],
                'is_eu' => [
                    'show' => 'cfgeo-show-from-eu',
                    'hide' => 'cfgeo-hide-from-eu',
                ],
            ],
        ]);
    }

    /*
     * Get generated CSS code in HTML and AJAX
     * @verson    1.0.0
     */
    public function get_generated_css()
    {
        $request_action = isset($_REQUEST['action']) && is_scalar($_REQUEST['action']) ? sanitize_text_field((string) $_REQUEST['action']) : '';
        $is_ajax = ($request_action == 'cfgp_display_control_css');

        $CFGEO = CFGP_U::public_geolocation();

        if (empty($CFGEO) || !is_array($CFGEO)) {
            return;
        }

        $css_show = $css_hide = [];

        $css_parameters = self::get_css_parameters();
        $properties = is_array($css_parameters) && isset($css_parameters['properties']) && is_array($css_parameters['properties'])
            ? $css_parameters['properties']
            : [];
        $allowed_css = apply_filters('cfgp/public/css/allowed', $properties);
        $allowed_css = self::normalize_css_property_keys($allowed_css);

        foreach ($CFGEO as $key => $geo) {
            if (!is_scalar($geo) || $geo === '' || !in_array($key, $allowed_css, true)) {
                continue;
            }
            $geo = sanitize_html_class(sanitize_title((string) $geo));
            if ($geo === '') {
                continue;
            }
            $css_show['geo-' . $key . '-' . $geo] = '.cfgeo-show-in-' . $geo;
            $css_hide['geo-' . $key . '-' . $geo] = '.cfgeo-hide-from-' . $geo;
        }

        $controls = is_array($css_parameters) && isset($css_parameters['controls']) && is_array($css_parameters['controls']) ? $css_parameters['controls'] : [];
        foreach ($controls as $key => $classes) {
            if (!is_array($classes) || !isset($classes['show'], $classes['hide'])) {
                continue;
            }

            $show_class = self::normalize_css_class_name($classes['show']);
            $hide_class = self::normalize_css_class_name($classes['hide']);
            if ($show_class === '' || $hide_class === '') {
                continue;
            }
            $is_active = !empty($CFGEO[$key]);
            $css_show[$key] = '.' . ($is_active ? $show_class : $hide_class);
            $css_hide[$key] = '.' . ($is_active ? $hide_class : $show_class);
        }

        $css_show = self::normalize_css_selectors(apply_filters('cfgp/public/css/show', $css_show));
        $css_hide = self::normalize_css_selectors(apply_filters('cfgp/public/css/hide', $css_hide));
        $inactive_show_selectors = self::inactive_show_selectors($css_show);

        ob_start('trim', 0, PHP_OUTPUT_HANDLER_REMOVABLE);

        if (!empty($inactive_show_selectors) || !empty($css_hide)) :
            if ($is_ajax) {
                header('Content-type: text/css', true);
                header('Cache-Control: no-cache, must-revalidate'); // HTTP/1.1
                header('Expires: Sat, 26 Jul 1997 05:00:00 GMT'); // Date in the past
            }
            if (!empty($inactive_show_selectors)) {
				// phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- CSS selectors are generated and sanitized internally.
				echo $inactive_show_selectors . '{display:none !important;}';
			}

			if (!empty($css_hide)) {
				// phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- CSS selectors are generated and sanitized internally.
				echo implode(',', $css_hide) . '{display:none !important;}';
			}

			do_action('cfgp/public/css');
        endif;

        $css = '';

        if (ob_get_level()) {
            $css = ob_get_contents();
            ob_end_clean();
        }

        echo wp_kses_post(apply_filters('cfgp/public/css', $css, $css_show, $css_hide, $allowed_css));

        if ($is_ajax) {
            exit;
        }
    }

    /**
     * Normalize a class token generated from API data or parameter definitions.
     *
     * @param mixed $class_name
     * @return string
     */
    private static function normalize_css_class_name($class_name)
    {
        if (!is_scalar($class_name)) {
            return '';
        }

        return sanitize_html_class((string) $class_name);
    }

    /**
     * @param mixed $keys
     * @return array
     */
    private static function normalize_css_property_keys($keys)
    {
        if (!is_array($keys)) {
            return [];
        }

        $normalized = [];
        foreach ($keys as $key) {
            if (is_string($key) && $key !== '') {
                $normalized[] = $key;
            }
        }

        return array_values(array_unique($normalized));
    }

    /**
     * Keep only simple, validated class selectors returned through public filters.
     *
     * @param mixed $selectors
     * @return array
     */
    private static function normalize_css_selectors($selectors)
    {
        if (!is_array($selectors)) {
            return [];
        }

        $normalized = [];
        foreach ($selectors as $selector) {
            if (!is_scalar($selector)) {
                continue;
            }

            $selector = trim((string) $selector);
            if (!preg_match('/^\.([A-Za-z0-9_-]+)$/', $selector, $matches)) {
                continue;
            }

            $class_name = self::normalize_css_class_name($matches[1]);
            if ($class_name !== '') {
                $normalized['.' . $class_name] = '.' . $class_name;
            }
        }

        $normalized = array_values($normalized);
        sort($normalized, SORT_STRING);

        return $normalized;
    }

    /**
     * Hide show-prefixed classes only when none of the active classes is present.
     * A matching active hide class is deliberately included in the exclusions so
     * multiple active show conditions retain their historical OR behavior.
     *
     * If an element also matches a selector in the active hide list, the explicit
     * hide rule below wins and the element remains hidden.
     *
     * @param array $active_selectors
     * @return string
     */
    private static function inactive_show_selectors($active_selectors)
    {
        $not_selectors = '';
        foreach ($active_selectors as $selector) {
            $not_selectors .= ':not(' . esc_attr($selector) . ')';
        }

        $prefix_selectors = [
            '*[class="cfgeo-show-in-"]',
            '*[class*="cfgeo-show-in-"]',
            '*[class^="cfgeo-show-in-"]',
            '*[class="cfgeo-show-from-"]',
            '*[class*="cfgeo-show-from-"]',
            '*[class^="cfgeo-show-from-"]',
        ];

        foreach ($prefix_selectors as &$selector) {
            $selector .= $not_selectors;
        }
        unset($selector);

        return implode(',', $prefix_selectors);
    }

    /*
     * Load CSS via AJAX for cache purposes
     * @verson    1.0.0
     */
    public function css_js_suppport()
    { ?>
<script>
/* <![CDATA[ */
(function(doc){
	async function cfgp_display_control_css () {
		var css = doc.getElementById('cfgp-display-control-css'),
			css_original = css.innerHTML;
		if( css ) {
			const response = await fetch('<?php echo esc_url(admin_url('/admin-ajax.php')); ?>', {
				method: 'POST',
				headers: {
					'Cache-Control': 'no-cache, no-store, must-revalidate', 
					'Pragma': 'no-cache', 
					'Expires': '0'
				},
				body: new URLSearchParams({
					action: 'cfgp_display_control_css',
					nonce: css.dataset.nonce
				})
			}).catch((error) => {
				console.error('<?php
                    echo esc_attr(esc_html__('The geo controller could not update the CSS.', 'cf-geoplugin'));
        ?>');
				
				setTimeout(function(){
					css.innerHTML = css_original;
					css.ajaxError = true;
				}, 10);
				
				return;
			});
			
			css.innerHTML = await response.text();
			css.ajaxError = false;
		}
		return css;
	}
	cfgp_display_control_css().then(function(data){
		if( data.ajaxError ) {
			data.dataset.ajax='error';
		} else {
			data.dataset.ajax='loaded';
		}
	});
}(document));
/* ]]> */
</script>
	<?php }

    /*
     * Hide HTTP referrer
     * @verson    1.0.0
     */
    public function hide_http_referrer_headers()
    { ?><meta name="referrer" content="no-referrer"/><?php }

    /*
     * JavaScript Plugin support
     * @verson    1.0.0
     */
    public function javascript_support()
    {
        $CFGEO = CFGP_U::public_geolocation();

        if (empty($CFGEO)) {
            return;
        }
        ?>
<!-- <?php esc_html_e('CF Geoplugin JavaScript Objects', 'cf-geoplugin'); ?> -->
<script id="cfgp-display-control-js" type="text/javascript">
/* <![CDATA[ */
	window.wp = window.wp || {};
	window.wp.geo = window.wp.geo || {};
	if(typeof cf == 'undefined') var cf = {};
	cf.geoplugin = {url:window.location.href,host:window.location.hostname,protocol:window.location.protocol.replace(/\:/g,'')
	<?php

        $exclude = array_map('trim', apply_filters('cfgp/public/js/exclude', explode(',', 'state,continentCode,areaCode,dmaCode,timezoneName,currencySymbol,currencyConverter,error,status,runtime,error_message')));
        $js      = [];

        $CFGEO = array_merge($CFGEO, [
            'flag' => '',
            'key'  => CFGP_U::KEY(),
        ]);

        if (isset($CFGEO['country_code']) && !empty($CFGEO['country_code'])) {
            $CFGEO = array_merge($CFGEO, [
                'flag' => apply_filters(
                    'cfgp/javascript_support/flag',
                    CFGP_ASSETS . '/flags/4x3/'.strtolower($CFGEO['country_code']) . '.svg',
                    [
                        'root'      => CFGP_ASSETS . '/flags',
                        'path'      => CFGP_ASSETS . '/flags/4x3',
                        'file'      => strtolower($CFGEO['country_code']) . '.svg',
                        'filename'  => strtolower($CFGEO['country_code']),
                        'extension' => 'svg',
                        'url'       => CFGP_ASSETS . '/flags/4x3/'.strtolower($CFGEO['country_code']) . '.svg',
                    ]
                ),
            ]);
        }

        $json_flags = JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT;

        foreach ($CFGEO as $name => $value) {
            if (in_array($name, $exclude, true) === false) {
                $json_name  = wp_json_encode((string)$name, $json_flags);
                $json_value = wp_json_encode((string)$value, $json_flags);

                if ($json_name !== false && $json_value !== false) {
                    $js[] = sprintf('%1$s:%2$s', $json_name, $json_value);
                }
            }
        }

        $js = apply_filters('cfgp/public/js/objects', $js);

        echo wp_kses_post(',' . join(',', $js));
        ?>}
	window.cfgeo = cf.geoplugin;
	window.wp.geo = window.cfgeo;
<?php if (defined('WP_CF_GEO_DEBUG') && WP_CF_GEO_DEBUG === true) : ?>
	console.log({' <?php esc_attr_e('CF Geoplugin JavaScript Objects', 'cf-geoplugin'); ?>':window.wp.geo});
<?php endif; ?>
/* ]]> */
</script>
	<?php }

    /*
     * Add Geo Tag
     * @verson    2.0.0
     */
    public function append_geo_tags()
    {
        $post = get_post();

        if ($post && is_object($post) && in_array($post->post_type, CFGP_Options::get('enable_geo_tag', []), true)) {
            $geo_data = apply_filters('cfgp/public/geo_tags', [
                'geo.enable'    => get_post_meta($post->ID, 'cfgp-geotag-enable', true),
                'geo.address'   => get_post_meta($post->ID, 'cfgp-dc-title', true),
                'geo.region'    => get_post_meta($post->ID, 'cfgp-region', true),
                'geo.placename' => get_post_meta($post->ID, 'cfgp-placename', true),
                'geo.latitude'  => get_post_meta($post->ID, 'cfgp-latitude', true),
                'geo.longitude' => get_post_meta($post->ID, 'cfgp-longitude', true),
            ], $post);

            $enable = $geo_data['geo.enable'];

            unset($geo_data['geo.enable']);

            $geo_data = array_map('sanitize_text_field', $geo_data);

            if ($enable) {
                if (!empty($geo_data['geo.region']) && !empty($geo_data['geo.placename'])) {
                    printf(
                        '<meta name="geo.region" content="%s-%s" />' . PHP_EOL,
                        esc_attr($geo_data['geo.region']),
                        esc_attr($geo_data['geo.placename'])
                    );
                }

                if (!empty($geo_data['geo.address'])) {
                    printf(
                        '<meta name="DC.title" content="%s" />' . PHP_EOL,
                        esc_attr($geo_data['geo.address'])
                    );
                }

                if (!empty($geo_data['geo.placename'])) {
                    printf(
                        '<meta name="geo.placename" content="%s" />' . PHP_EOL,
                        esc_attr($geo_data['geo.placename'])
                    );
                }

                if (!empty($geo_data['geo.longitude']) && !empty($geo_data['geo.latitude'])) {
                    printf(
                        '<meta name="geo.position" content="%s;%s" />' . PHP_EOL,
                        esc_attr($geo_data['geo.latitude']),
                        esc_attr($geo_data['geo.longitude'])
                    );

                    printf(
                        '<meta name="ICBM" content="%s;%s" />' . PHP_EOL,
                        esc_attr($geo_data['geo.latitude']),
                        esc_attr($geo_data['geo.longitude'])
                    );
                }
            }
        }
    }

    /*
     * Output buffer start
     * @verson    1.0.0
     */
    public function output_buffer_start()
    {
        if ($this->output_buffer_level !== null || wp_doing_ajax() || wp_is_json_request()
            || is_feed() || is_trackback() || (defined('REST_REQUEST') && REST_REQUEST)) {
            return;
        }

        if (ob_start(function ($content, $phase) {
            try {
                return $this->output_buffer_callback($content);
            } finally {
                // Clear ownership even if another component ends this buffer.
                if ($phase & PHP_OUTPUT_HANDLER_FINAL) {
                    $this->output_buffer_level = null;
                }
            }
        })) {
            $this->output_buffer_level = ob_get_level();
            // Give our buffer a chance to finish before WordPress flushes the stack.
            $this->add_action('shutdown', 'output_buffer_end', 0);
        }
    }

    /*
     * Output buffer end
     * @verson    1.0.0
     */
    public function output_buffer_end()
    {
        // A nested buffer belongs to another component. Leave the stack intact so WordPress
        // or PHP can flush it in order and pass its output through our callback.
        if ($this->output_buffer_level !== null && ob_get_level() === $this->output_buffer_level) {
            ob_end_flush();
        }
    }

    /*
     * Output buffer callback
     * @verson    1.0.0
     */
    public function output_buffer_callback($content)
    {

        foreach (headers_list() as $header) {
            if (stripos($header, 'Content-Disposition: attachment') === 0
                || (stripos($header, 'Content-Type:') === 0 && stripos($header, 'text/html') === false)) {
                return $content;
            }
        }

        // Replace placeholders only in HTML responses.
        if ($API = CFGP_U::public_geolocation()) {
            $remove_tags = [
                'error',
                'error_message',
                'postcode',
            ];

            $tokens = [];
            foreach (apply_filters('cfgp/render/tags', $API) as $key => $value) {
                if (in_array($key, $remove_tags, true)) {
                    continue;
                }
                if (is_scalar($value)) {
                    $tokens['%%' . $key . '%%'] = esc_html((string)$value);
                }
            }
        }

        if (empty($tokens)) {
            return $content;
        }
        $parts = preg_split('~(<(?:script|style)\b[^>]*>.*?</(?:script|style)\s*>)~is', $content, -1, PREG_SPLIT_DELIM_CAPTURE);
        if ($parts === false) {
            return $content;
        }
        foreach ($parts as $index => &$part) {
            if ($index % 2 === 0) {
                $part = strtr($part, $tokens);
            }
        }
        unset($part);
        return implode('', $parts);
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
