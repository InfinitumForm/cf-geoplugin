<?php
/**
 * Administrator consent for the GeoAPI service.
 *
 * @package cf-geoplugin
 */

if (!defined('ABSPATH')) {
    exit;
}

final class CFGP_Consent
{
    const OPTION = 'cfgp_geoapi_connected';
    const MIGRATION = 'cfgp_geoapi_consent_migration';
    const ACTION = 'cfgp_geoapi_consent';

    public static function register()
    {
        add_action('admin_notices', [__CLASS__, 'notice']);
        add_action('network_admin_notices', [__CLASS__, 'notice']);
        add_action('admin_post_' . self::ACTION, [__CLASS__, 'save']);
        add_action('init', [__CLASS__, 'migrate'], 0);
    }

    private static function choice($network)
    {
        return $network ? get_site_option(self::OPTION, null) : get_option(self::OPTION, null);
    }

    private static function is_enabled($choice)
    {
        // Keep the explicit string setting and the original boolean opt-in.
        return in_array($choice, ['enabled', '1', 1, true], true);
    }

    private static function is_disabled($choice)
    {
        return in_array($choice, ['disabled', '', false], true);
    }

    private static function effective_choice($network)
    {
        $choice = self::choice($network);
        if (!$network && is_multisite() && $choice === null) {
            $choice = self::choice(true);
        }

        return $choice;
    }

    public static function connected()
    {
        // Some old releases wrote '0' both on activation and on disconnect.
        return self::is_enabled(self::effective_choice(is_multisite() && is_network_admin()));
    }

    private static function can_manage($network)
    {
        return current_user_can($network ? 'manage_network_options' : 'manage_options');
    }

    private static function settings_url($network)
    {
        $page = 'admin.php?page=' . CFGP_NAME . '-settings';
        return $network ? network_admin_url($page) : admin_url($page);
    }

    private static function nonce_action($scope, $choice)
    {
        $id = $scope === 'network' ? get_current_network_id() : get_current_blog_id();
        return self::ACTION . '-' . $scope . '-' . $id . '-' . $choice;
    }

    public static function disclosure()
    {
        return __('GeoAPI requests can send visitor and server IP addresses, the site hostname, plugin version, timestamp, and lookup options such as currency, DNS, and spam checks. Requests can include subscription or authentication credentials where applicable. Installation enrollment also sends the site hostname, installation ID, registration key, and enrollment ticket. If local IP detection cannot determine a public address, the site may contact ident.me, which receives the server IP address. Connecting GeoAPI also permits the subscription screen to fetch the current product catalog from wpgeocontroller.com, which receives the server IP address.', 'cf-geoplugin');
    }

    public static function notice()
    {
        $network = is_multisite() && is_network_admin();
        $choice = self::effective_choice($network);
        if (!self::can_manage($network) || self::is_enabled($choice) || self::is_disabled($choice)) {
            return;
        }

        ?>
        <div class="notice notice-warning">
            <?php self::consent_message($network); ?>
        </div>
        <?php
    }
	
	public static function consent_message($network, $reconnect = false) {
        if (!self::can_manage($network)) {
            return;
        }
        if (!$reconnect && self::is_disabled(self::effective_choice($network))) {
            esc_html_e('GeoAPI is disconnected. You can reconnect in Geo Controller settings.', 'cf-geoplugin');
            return;
        }
        ?>
        <?php if (!$reconnect) : ?>
		<p><strong><?php esc_html_e('Geo Controller - Action required', 'cf-geoplugin'); ?></strong></p>
        <?php endif; ?>
		<p><?php esc_html_e('To comply with the WordPress.org plugin review requirements, GeoAPI now requires your explicit consent before connecting to the geolocation service. This is a compliance requirement, not a change to our service, pricing or your existing subscription.', 'cf-geoplugin'); ?></p>
		<p><?php echo esc_html(self::disclosure()); ?></p>
		<?php if ($network) : ?>
			<p><?php esc_html_e('Network consent applies to sites that have no saved GeoAPI preference.', 'cf-geoplugin'); ?></p>
		<?php endif; ?>
		<p>
			<a href="<?php echo esc_url(CFGP_STORE . '/terms-and-conditions/'); ?>" target="_blank"><?php esc_html_e('Terms of Use', 'cf-geoplugin'); ?></a> |
			<a href="<?php echo esc_url(CFGP_STORE . '/privacy-policy/'); ?>" target="_blank"><?php esc_html_e('Privacy Policy', 'cf-geoplugin'); ?></a>
		</p>
		<?php self::form($network, 'enabled');
	}

    public static function disconnect_control()
    {
        $network = is_multisite() && is_network_admin();
        if (!self::can_manage($network)) {
            return;
        }

        if (self::is_disabled(self::effective_choice($network))) {
            ?>
            <h2><?php esc_html_e('GeoAPI connection', 'cf-geoplugin'); ?></h2>
            <?php
            self::consent_message($network, true);
            return;
        }

        if (!self::connected()) {
            return;
        }

        ?>
        <h2><?php esc_html_e('GeoAPI connection', 'cf-geoplugin'); ?></h2>
        <?php if ($network) : ?>
            <p><?php esc_html_e('Disconnecting the network stops remote lookups for sites that use the network preference. Sites with their own consent manage their connection in site settings.', 'cf-geoplugin'); ?></p>
        <?php endif; ?>
        <?php self::form($network, 'disabled');
    }

    private static function form($network, $choice)
    {
        $scope = $network ? 'network' : 'site';
        $connect = $choice === 'enabled';
        ?>
        <form method="post" action="<?php echo esc_url(admin_url('admin-post.php')); ?>">
            <input type="hidden" name="action" value="<?php echo esc_attr(self::ACTION); ?>">
            <input type="hidden" name="cfgp_scope" value="<?php echo esc_attr($scope); ?>">
            <input type="hidden" name="cfgp_geoapi_choice" value="<?php echo esc_attr($choice); ?>">
            <?php wp_nonce_field(self::nonce_action($scope, $choice), '_wpnonce', false); ?>
            <p><button type="submit" class="button <?php echo $connect ? 'button-primary' : 'button-secondary'; ?>"><?php
                echo esc_html($connect ? __('Connect GeoAPI', 'cf-geoplugin') : __('Disconnect GeoAPI', 'cf-geoplugin'));
            ?></button></p>
        </form>
        <?php
    }

    public static function save()
    {
        if (sanitize_text_field(wp_unslash($_SERVER['REQUEST_METHOD'] ?? '')) !== 'POST') {
            wp_die(esc_html__('Use the GeoAPI connection form to change consent.', 'cf-geoplugin'), '', ['response' => 405]);
        }

        $scope = sanitize_text_field(wp_unslash($_POST['cfgp_scope'] ?? ''));
        $choice = sanitize_text_field(wp_unslash($_POST['cfgp_geoapi_choice'] ?? ''));
        $nonce = sanitize_text_field(wp_unslash($_POST['_wpnonce'] ?? ''));
        $network = $scope === 'network';
        if (sanitize_text_field(wp_unslash($_POST['action'] ?? '')) !== self::ACTION
            || (!$network && $scope !== 'site') || ($network && !is_multisite()) || !self::can_manage($network)
            || !in_array($choice, ['enabled', 'disabled'], true)
            || !wp_verify_nonce($nonce, self::nonce_action($scope, $choice))) {
            wp_die(esc_html__('You are not allowed to change GeoAPI consent.', 'cf-geoplugin'), '', ['response' => 403]);
        }

        if ($network) {
            update_site_option(self::OPTION, $choice);
        } else {
            update_option(self::OPTION, $choice, false);
        }
        if (self::choice($network) !== $choice) {
            wp_die(esc_html__('GeoAPI consent could not be saved. Please try again.', 'cf-geoplugin'), '', ['response' => 500]);
        }

        wp_safe_redirect(self::settings_url($network), 303);
        exit;
    }

    private static function existing_installation($network)
    {
        return ($network && isset(get_site_option('active_sitewide_plugins', [])[plugin_basename(CFGP_FILE)]))
            || get_option(CFGP_NAME . '-activation') || get_option(CFGP_NAME . '-version') || get_option(CFGP_NAME . '-ID')
            || get_option(CFGP_NAME . '-license') || get_option(CFGP_NAME);
    }

    private static function migration_done($network)
    {
        return $network ? get_site_option(self::MIGRATION) : get_option(self::MIGRATION);
    }

    private static function complete_migration($network)
    {
        return $network ? add_site_option(self::MIGRATION, 'done') : add_option(self::MIGRATION, 'done', '', false);
    }

    public static function record_activation($network)
    {
        // Record fresh installs before the activation hook writes historical options.
        $network = is_multisite() && $network;
        if (!self::migration_done($network) && !self::existing_installation($network)) {
            self::complete_migration($network);
        }
    }

    private static function migration_recipients($network)
    {
        $capability = $network ? 'manage_network_options' : 'manage_options';
        $recipients = [];
        $collect = static function ($user) use ($capability, &$recipients) {
            if ($user && user_can($user, $capability) && is_email($user->user_email)) {
                $recipients[strtolower($user->user_email)] = $user->user_email;
            }
        };

        $page = 1;
        do {
            $users = get_users([
                'blog_id' => get_current_blog_id(),
                'number' => 100,
                'paged' => $page++,
                'orderby' => 'ID',
                'order' => 'ASC',
            ]);
            foreach ($users as $user) {
                $collect($user);
            }
        } while (count($users) === 100);

        if (is_multisite()) {
            foreach (get_super_admins() as $login) {
                $collect(get_user_by('login', $login));
            }
        }

        return $recipients;
    }

    public static function migrate()
    {
        if (defined('WP_SANDBOX_SCRAPING') && WP_SANDBOX_SCRAPING) {
            return;
        }

        $network = is_multisite() && isset(get_site_option('active_sitewide_plugins', [])[plugin_basename(CFGP_FILE)]);
        if (self::migration_done($network)) {
            return;
        }

        // Lock against the main site's options table for all requests in a network.
        $main_site_id = $network ? get_main_site_id() : get_current_blog_id();
        $switched = (int) get_current_blog_id() !== (int) $main_site_id;
        if ($switched) {
            switch_to_blog($main_site_id);
        }

        $lock = false;
        try {
            $lock = CFGP_API_State::lock(self::MIGRATION);
            if (!$lock) {
                return;
            }

            // Another request may have completed the migration between the first read and the lock.
            if ($network) {
                wp_cache_delete(get_current_network_id() . ':' . self::MIGRATION, 'site-options');
                wp_cache_delete(get_current_network_id() . ':notoptions', 'site-options');
            } else {
                wp_cache_delete(self::MIGRATION, 'options');
                wp_cache_delete('notoptions', 'options');
            }
            if (self::migration_done($network) || !self::existing_installation($network)) {
                return;
            }

            // Persist before handing off to mail so concurrent and later requests cannot send again.
            if (!self::complete_migration($network)) {
                return;
            }
            $choice = self::effective_choice($network);
            if (self::is_enabled($choice) || self::is_disabled($choice)) {
                return;
            }

            $subject = __('Geo Controller: WordPress.org requires your consent', 'cf-geoplugin');
            $message = implode("\n\n", [
                __('The WordPress.org plugin review requires an administrator to explicitly authorize GeoAPI. This is a plugin review requirement, not a voluntary change to our service.', 'cf-geoplugin'),
                __('Your existing licenses and settings are preserved. New remote lookups require administrator authorization.', 'cf-geoplugin'),
                __('Open Geo Controller settings to review the data disclosure and connect GeoAPI.', 'cf-geoplugin'),
                esc_url_raw(self::settings_url($network)),
            ]);
            foreach (self::migration_recipients($network) as $recipient) {
                wp_mail($recipient, $subject, $message);
            }
        } finally {
            CFGP_API_State::unlock($lock);
            if ($switched) {
                restore_current_blog();
            }
        }
    }
}
