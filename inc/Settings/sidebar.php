<?php
/**
 * Sidebars
 *
 * @version       1.0.0
 */
// Prevent direct access.
if (!defined('WPINC')) {
    exit;
}

if (!defined('ABSPATH')) {
    exit;
}

if (!class_exists('CFGP_Sidebar', false)) :
    class CFGP_Sidebar extends CFGP_Global
    {
        public function __construct()
        {
            $this->add_action('cfgp/page/main_page/sidebar', 'statistic', 10);
            $this->add_action('cfgp/page/defender/sidebar', 'statistic', 10);
            $this->add_action('cfgp/page/google_map/sidebar', 'statistic', 10);
            $this->add_action('cfgp/page/seo_redirection/sidebar', 'statistic', 10);
            $this->add_action('cfgp/page/debug/sidebar', 'statistic', 10);
            $this->add_action('cfgp/page/settings/sidebar', 'statistic', 10);
            //	$this->add_action('cfgp/page/license/sidebar', 'statistic', 10);

            $this->add_action('cfgp/page/main_page/sidebar', 'rss_feed', 10);
            //	$this->add_action('cfgp/page/defender/sidebar', 'rss_feed', 10);
            $this->add_action('cfgp/page/google_map/sidebar', 'rss_feed', 10);
            $this->add_action('cfgp/page/seo_redirection/sidebar', 'rss_feed', 10);
            $this->add_action('cfgp/page/debug/sidebar', 'rss_feed', 10);
            $this->add_action('cfgp/page/settings/sidebar', 'rss_feed', 10);
            //	$this->add_action('cfgp/page/license/sidebar', 'rss_feed', 10);

            $this->add_action('cfgp/page/main_page/sidebar', 'sidebar_affiliate', 40);
            $this->add_action('cfgp/page/defender/sidebar', 'sidebar_affiliate', 40);
            $this->add_action('cfgp/page/google_map/sidebar', 'sidebar_affiliate', 40);
            $this->add_action('cfgp/page/seo_redirection/sidebar', 'sidebar_affiliate', 40);
            $this->add_action('cfgp/page/debug/sidebar', 'sidebar_affiliate', 40);
            $this->add_action('cfgp/page/settings/sidebar', 'sidebar_affiliate', 40);
            $this->add_action('cfgp/page/license/sidebar', 'sidebar_affiliate', 40);

            $this->add_action('cfgp/dashboard/widget/statistic', 'sidebar_statistic', 10);
            $this->add_action('cfgp/dashboard/widget/statistic', 'dashboard_footer', 10);

            $this->add_action('cfgp/dashboard/widget/feed', 'dashboard_feed', 10);

            $this->add_action('cfgp/sidebar_statistic/list/after/dashboard', 'sidebar_statistic_plugin_info', 10);
        }

        /**
         * RSS Feed sidebar
         *
         * @since    8.0.0
         **/
        public function rss_feed()
        {
            if (!current_user_can('manage_options') || (CFGP_NETWORK_ADMIN && !current_user_can('manage_network_options'))) {
                return;
            }
            $enabled = (bool) CFGP_Options::get('enable_store_news', 0);
            $RSS = $enabled ? CFGP_DB_Cache::get('cfgp-rss') : '';
            ?>
<div class="postbox" id="cfgp-postbox-rss" data-nonce="<?php echo esc_attr(wp_create_nonce(CFGP_NETWORK_ADMIN ? 'cfgp-live-news-network' : 'cfgp-live-news')); ?>"<?php if (CFGP_NETWORK_ADMIN) : ?> data-network="1"<?php endif; ?>>
    <div class="postbox-header">
        <h2 class="hndle"><span><?php esc_html_e('Live News & info', 'cf-geoplugin'); ?></span></h2>
    </div>
    <div class="inside">
        <div class="cfgp-news-opt-in"<?php if ($enabled) : ?> hidden<?php endif; ?>>
            <p><?php esc_html_e('Receive plugin announcements, service updates, and important notices directly in this sidebar.', 'cf-geoplugin'); ?></p>
            <label><input type="checkbox" class="cfgp-news-enable" autocomplete="off"> <?php esc_html_e('Enable Live News & Info', 'cf-geoplugin'); ?></label>
            <p class="description"><?php esc_html_e('Optional. Does not affect plugin functionality or GeoAPI access.', 'cf-geoplugin'); ?></p>
        </div>
        <div class="cfgp-news-content<?php echo esc_attr($enabled && !$RSS ? ' cfgp-load-rss-feed' : ''); ?>"><?php echo wp_kses_post($RSS ?: ''); ?></div>
        <p class="cfgp-news-status" role="status"></p>
        <p class="cfgp-news-controls"<?php if (!$enabled) : ?> hidden<?php endif; ?>>
            <a href="#" class="cfgp-news-retry" hidden><?php esc_html_e('Try again', 'cf-geoplugin'); ?></a>
            <a href="#" class="cfgp-news-disable"><?php esc_html_e('Disable Live News & Info', 'cf-geoplugin'); ?></a>
        </p>
    </div>
</div>
	<?php }

        /**
         * Statistic sidebar container
         *
         * @since    8.0.0
         **/
        public function statistic()
        {
            ?>
<div class="postbox" id="cfgp-postbox-statistic">
	<div class="postbox-header">
		<h2 class="hndle"><span><?php esc_html_e('Statistic', 'cf-geoplugin'); ?></span></h2>
	</div>
	<div class="inside">
		<?php $this->sidebar_statistic(); ?>
	</div>
</div>
	<?php }

        /**
         * Statistic sidebar
         *
         * @since    8.0.0
         **/
        public function sidebar_statistic() {
			$network = is_multisite() && is_network_admin();
			
			if(!CFGP_Consent::connected()) {
				?>
				<div id="cfgp-statistic">
					<?php CFGP_Consent::consent_message($network); ?>
				</div>
				<?php
				return;
			}
		
			$current_screen_base = get_current_screen()->base;
			$api_status = CFGP_U::api('status');
			$available_lookup = CFGP_U::api('available_lookup');
			$ip = CFGP_U::api('ip');
			$ip_version = CFGP_U::api('ip_version');
			$address = CFGP_U::api('address');
			$runtime = CFGP_U::api('runtime');
			$country_flag = CFGP_U::admin_country_flag(CFGP_U::api('country_code'));
			$license_expire = CFGP_License::expire_date();
			?>
			<ul id="cfgp-statistic">
				<?php
				do_action('cfgp/sidebar_statistic/list/before', $this);
				do_action("cfgp/sidebar_statistic/list/before/{$current_screen_base}", $this);
				?>

				<li class="cfgp-statistic-address">
					<?php
					switch ($api_status) {
						case 505:
							$this->render_error('ERROR!', 'This version of Geo Controller is no longer supported by the API.');
							break;
						case 417:
							$this->render_error('NOT VALID!', 'Your IP address is invalid or falls within a private range.');
							break;
						case 403:
							$this->render_error('BANNED!', 'Your domain has been banned.');
							break;
						case 402:
							$this->render_error('API LIMITED', 'No information available.');
							break;
						case 401:
							$this->render_error('DISABLED!', 'The API key has been disabled due to unauthorized use.');
							break;
						case 200:
							?>
							<h3>
								<?php echo $country_flag ? wp_kses_post($country_flag) : '<span class="cfa cfa-globe"></span>'; ?>
								<?php echo esc_html("$ip (IPv$ip_version)"); ?>
							</h3>
							<p><?php echo esc_html($address); ?></p>
							<?php
							break;
						default:
							$this->render_error('ERROR!', 'An error occurred while communicating with the server.');

							break;
					}
					?>
				</li>

				<li class="cfgp-statistic-limit">
					<?php if (in_array($api_status, [200, 402])) : ?>
						<h3><?php $this->cfgp_lookup_status_icon($available_lookup); ?> <?php esc_html_e('Lookup', 'cf-geoplugin'); ?></h3>
						<?php
						if ($available_lookup === 'lifetime') :
							echo '<p>' . esc_html__('Congratulations, your license includes lifetime lookup access.', 'cf-geoplugin') . '</p>';
						elseif ($available_lookup === 'unlimited') :
							if ($license_expire) {
								printf('<p>%s <strong>%s</strong></p>',
									esc_html__('You have unlimited lookups available until:', 'cf-geoplugin'),
									esc_html($license_expire)
								);
							} else {
								echo '<p>' . esc_html__('You have unlimited lookups.', 'cf-geoplugin') . '</p>';
							}
						elseif (is_numeric($available_lookup)) :
							$used = CFGP_LIMIT - $available_lookup;
							$left = $available_lookup;
							printf(
								'<p>%s</p>',
								sprintf(
									/* translators: 1: used lookups, 2: remaining lookups, 3: daily lookup limit. */
									esc_html__('You have used %1$d of the %3$d available lookups. This means you have %2$d lookups remaining today.', 'cf-geoplugin'),
									absint($used),
									absint($left),
									absint(CFGP_LIMIT)
								)
							);

							if ($available_lookup <= (CFGP_LIMIT / 3)) {
								echo '<p style="color:#900">' . esc_html__('Your GeoAPI lookup allowance is running low. New geolocation lookups may become unavailable until the service allowance resets.', 'cf-geoplugin') . '</p>';
							}

							if (CFGP_License::requires_renewal()) {
								echo '<p>' . esc_html__('Your GeoAPI subscription has expired. The applicable lookup allowance is determined by the external service.', 'cf-geoplugin') . '</p>';
								if (CFGP_License::get('url')) {
									echo '<p><a href="' . esc_url(CFGP_License::get('url')) . '" target="_blank" rel="noopener noreferrer"><strong>' . esc_html__('Renew your license', 'cf-geoplugin') . '</strong></a></p>';
								}
							} else {
								echo '<p>' . wp_kses_post(sprintf(
									/* translators: 1: link to unlimited lookup documentation, 2: link to the license activation screen. */
									__('If you want to get %1$s, you need to %2$s.', 'cf-geoplugin'),
									'<a href="' . esc_url(CFGP_STORE . '/documentation/quick-start/what-do-i-get-from-unlimited-license') . '" target="_blank">' . esc_html__('unlimited lookups', 'cf-geoplugin') . '</a>',
									'<a href="' . esc_url(CFGP_U::admin_url('admin.php?page=cf-geoplugin-activate')) . '" target="_blank"><strong>' . esc_html__('activate your license', 'cf-geoplugin') . '</strong></a>'
								)) . '</p>';
							}
						elseif ($available_lookup == 0) :
							echo '<p style="color:#900">' . esc_html__('You have used all your lookups. They will be available again tomorrow.', 'cf-geoplugin') . '</p>';
						endif;

						?>
					<?php else : ?>
						<h3><?php $this->cfgp_lookup_status_icon(0); ?> <?php esc_html_e('Lookup', 'cf-geoplugin'); ?></h3>
						<p style="color:#900"><?php esc_html_e('Lookup is not available.', 'cf-geoplugin'); ?></p>
					<?php endif; ?>
				</li>

				<li class="cfgp-statistic-quality">
					<h4>
						<?php esc_html_e('Quality', 'cf-geoplugin'); ?>
						<?php $this->cfgp_runtime_status_icon($runtime); ?>
						(<?php echo number_format((float)$runtime, 2, '.', ''); ?>s)
					</h4>
				</li>

				<?php
				do_action('cfgp/sidebar_statistic/list/after', $this);
				do_action("cfgp/sidebar_statistic/list/after/{$current_screen_base}", $this);
				?>
			</ul>
			<?php
		}

		/**
		 * Render standardized error block
		 */
		private function render_error(string $title, string $message) {
			printf('<h3><span class="cfa cfa-close"></span> %s</h3><p>%s</p>',
				esc_html($title),
				esc_html($message)
			);
		}

        /**
         * Digital Ocean sidebar
         *
         * @since    8.0.0
         **/
        public function sidebar_affiliate()
        { ?>
	<h3 style="text-align:center;"><?php esc_html_e('60%+ Off on Referral:', 'cf-geoplugin'); ?></h3>
<a href="https://www.digitalocean.com/?refcode=a4160dafc356&utm_campaign=Referral_Invite&utm_medium=Referral_Program&utm_source=badge" title="<?php esc_attr_e('Geo Controller uses an API hosted on Digital Ocean servers. Get yours now!', 'cf-geoplugin'); ?>" target="_blank"><img src="<?php echo esc_url(CFGP_ASSETS); ?>/images/Logo-DigitalOcean.jpg" alt="<?php esc_attr_e('Geo Controller Uses an API Hosted on Digital Ocean Cloud Servers. Get yours now!', 'cf-geoplugin'); ?>" style="margin:0 auto 0 auto; display:block !important; width:100%; max-width:100%; height:auto; border: 1px solid #c3c4c7; box-shadow: 0 1px 1px rgb(0 0 0 / 4%);" /></a>

<?php /* ?>
<a href="https://portal.draxhost.com/?affid=1" title="<?php esc_attr_e('The Geo Controller official site is hosted on Drax Host servers. Interested in affordable and secure hosting?', 'cf-geoplugin'); ?>" target="_blank"><img src="<?php echo esc_url(CFGP_ASSETS); ?>/images/Logo-Drax-Host.jpg" alt="<?php esc_attr_e('The Geo Controller official site is hosted on Drax Host servers. Interested in affordable and secure hosting?', 'cf-geoplugin'); ?>" style="margin:15px auto 0 auto; display:block !important; width:100%; max-width:100%; height:auto; border: 1px solid #c3c4c7; box-shadow: 0 1px 1px rgb(0 0 0 / 4%);" /></a>

<a href="https://ref.nordvpn.com/laEhKqJEHDa" title="<?php esc_attr_e('The CF Gep plugin recommends using Nord VPN for testing.', 'cf-geoplugin'); ?>" class="affiliate-nordvpn" target="_blank"><img src="<?php echo esc_url(CFGP_ASSETS); ?>/images/Logo-NordVPN.jpg" alt="<?php esc_attr_e('The Geo Controller recommends using Nord VPN for testing.', 'cf-geoplugin'); ?>" style="margin:15px auto 0 auto; display:block !important; width:100%; max-width:100%; height:auto; border: 1px solid #c3c4c7; box-shadow: 0 1px 1px rgb(0 0 0 / 4%);" /></a>
<?php */ ?>
<hr style="margin:32px auto 32px auto;">
<a href="https://infinitumform.com/" title="<?php esc_attr_e('We have created many good projects, do you want to we create something for you?', 'cf-geoplugin'); ?>" target="_blank"><img src="<?php echo esc_url(CFGP_ASSETS); ?>/images/developed-by.png" alt="<?php esc_attr_e('We have created many good projects, do you want to we create something for you?', 'cf-geoplugin'); ?>" style="margin:0 auto; display:block !important; width:100%; max-width:200px; height:auto;" /></a>
<hr style="margin:32px auto 32px auto;">
	<?php }

        /**
         * Dashboard news feed
         *
         * @since    8.0.0
         **/
        public function dashboard_feed()
        {	// CFGP_DB_Cache::delete('cfgp-dashboard-rss');
            $RSS = CFGP_DB_Cache::get('cfgp-dashboard-rss'); ?>
	<div class="wordpress-news hide-if-no-js<?php echo(empty($RSS) ? ' cfgp-load-dashboard-rss-feed' : ''); ?>">
	<?php if ($RSS) : ?>
		<?php echo wp_kses_post($RSS ?? ''); ?>
	<?php else : ?>
		<ul class="rss-widget">
			<li style="background-color:transparent;"><?php esc_html_e('Loading...', 'cf-geoplugin'); ?></li>
		</ul>
	<?php endif; ?>
	</div>
	<div class="community-events-footer">
		<a href="<?php echo esc_url(CFGP_STORE); ?>/category/announcements" target="_blank"><?php esc_html_e('Announcements', 'cf-geoplugin'); ?> <span class="screen-reader-text"><?php esc_html_e('(opens in a new tab)', 'cf-geoplugin'); ?></span></a>
		| <a href="<?php echo esc_url(CFGP_STORE); ?>/category/information" target="_blank"><?php esc_html_e('Information', 'cf-geoplugin'); ?> <span class="screen-reader-text">(opens in a new tab)</span></a>
		| <a href="<?php echo esc_url(CFGP_STORE); ?>/category/tutorial" target="_blank"><?php esc_html_e('Tutorial', 'cf-geoplugin'); ?> <span class="screen-reader-text"><?php esc_html_e('(opens in a new tab)', 'cf-geoplugin'); ?></span></a> 
		| <a href="<?php echo esc_url(CFGP_STORE); ?>/category/case-study" target="_blank"><?php esc_html_e('Case Study', 'cf-geoplugin'); ?> <span class="screen-reader-text"><?php esc_html_e('(opens in a new tab)', 'cf-geoplugin'); ?></span></a>
	</div>
	<?php }

        /**
         * Dashboard footer in sidebar
         *
         * @since    8.0.0
         **/
        public function dashboard_footer()
		{
			$base_url = esc_url(CFGP_STORE);
			$Links_1 = [
				[
					'url'  => "{$base_url}/documentation/",
					'text' => __('Documentation', 'cf-geoplugin'),
				],
				[
					'url'  => "{$base_url}/pricing/",
					'text' => __('Pricing', 'cf-geoplugin'),
				],
				[
					'url'  => "{$base_url}/resources/",
					'text' => __('Resources', 'cf-geoplugin'),
				]
			];

			$Links_2 = [
				[
					'url'  => "{$base_url}/terms-and-conditions/",
					'text' => __('Terms & Conditions', 'cf-geoplugin'),
				],
				[
					'url'  => "{$base_url}/privacy-policy/",
					'text' => __('Privacy Policy', 'cf-geoplugin'),
				],
				[
					'url'  => "{$base_url}/cookie-policy/",
					'text' => __('Cookie Policy', 'cf-geoplugin'),
				]
			];
			
			$Links_3 = [
				[
					'url'  => "{$base_url}/disclaimer-legal-notice/",
					'text' => __('Disclaimer / Legal Notice', 'cf-geoplugin'),
				],
				[
					'url'  => "{$base_url}/accessibility-statement/",
					'text' => __('Accessibility Statement', 'cf-geoplugin'),
				]
			];

			$this->render_footer_links($Links_1);
			$this->render_footer_links($Links_2);
			$this->render_footer_links($Links_3);
			?>
			<p class="community-events-footer" id="cf-geoplugin-copyright" style="font-size:0.85em; text-align:center;">
				<?php
				printf(
					/* translators: 1: copyright start year, 2: current year. */
					esc_html__('Copyright © %1$d-%2$d Geo Controller. All rights reserved.', 'cf-geoplugin'),
					2015,
					(int) wp_date('Y')
				);
				?>
			</p>
			<?php
		}

		/**
		 * Render footer links in a single paragraph
		 *
		 * @param array $links List of links with 'url' and 'text'
		 */
		private function render_footer_links(array $links)
		{
			echo '<p class="community-events-footer" style="text-align:center;">';
			$output = [];

			foreach ($links as $link) {
				$output[] = sprintf(
					'<a href="%1$s" target="_blank">%2$s<span class="screen-reader-text">%3$s</span><span aria-hidden="true" class="dashicons dashicons-external"></span></a>',
					esc_url($link['url']),
					esc_html($link['text']),
					esc_html__('(opens in a new tab)', 'cf-geoplugin')
				);
			}

			echo wp_kses(
				implode(' | ', $output),
				[
					'a'    => [
						'href'   => true,
						'target' => true,
					],
					'span' => [
						'aria-hidden' => true,
						'class'       => true,
					],
				]
			);
			echo '</p>';
		}


        /**
         * Get plugin informations
         *
         * @since    8.0.0
         **/
        public function sidebar_statistic_plugin_info()
		{
			$plugin = CFGP_U::plugin_info([
				'version'      => true,
				'tested'       => true,
				'sections'     => true,
				'donate_link'  => true,
				'downloadlink' => true,
				'downloaded'   => true,
				'requires_php' => true,
				'requires'     => true,
				'last_updated' => true,
				'homepage'     => true,
			], false, false);

			if (!$plugin || is_wp_error($plugin)) {
				return;
			}
			?>
		<li class="cfgp-statistic-separator"></li>
		<li class="cfgp-statistic-plugin-details">
			<h3><i class="cfa cfa-plug" aria-hidden="true"></i> <?php esc_html_e('Geo Controller Details', 'cf-geoplugin'); ?></h3>
			<ul>
				<li><strong><?php esc_html_e('Last Updated', 'cf-geoplugin'); ?>:</strong> <span><?php echo esc_html(wp_date(CFGP_DATE_TIME_FORMAT, strtotime($plugin->last_updated))); ?></span></li>
				<li><strong><?php esc_html_e('Homepage', 'cf-geoplugin'); ?>:</strong> <span><a href="<?php echo esc_url($plugin->homepage); ?>" target="_blank"><?php echo esc_url($plugin->homepage); ?></a></span></li>
				<li><strong><?php esc_html_e('WordPress Support', 'cf-geoplugin'); ?>:</strong> <span><?php
					if (version_compare(get_bloginfo('version'), $plugin->requires, '>=')) {
						printf(
							'<span class="text-success">%s</span>',
							sprintf(
								/* translators: %s: current WordPress version. */
								esc_html__('Supported on WordPress version %s', 'cf-geoplugin'),
								esc_html(get_bloginfo('version'))
							)
						);
					} else {
						printf(
							'<span class="text-danger">%s</span>',
							sprintf(
								/* translators: %s: required WordPress version. */
								esc_html__('This plugin requires WordPress version %s or higher.', 'cf-geoplugin'),
								esc_html($plugin->requires)
							)
						);
					}
				?></span></li>
				<li><strong><?php esc_html_e('PHP Support', 'cf-geoplugin'); ?>:</strong> <?php
					preg_match("#^\d+(\.\d+)*#", PHP_VERSION, $match);

					if (version_compare(PHP_VERSION, $plugin->requires_php, '>=')) {
						printf(
							'<span class="text-success">%s</span>',
							sprintf(
								/* translators: %s: current PHP version. */
								esc_html__('Supported on PHP version %s', 'cf-geoplugin'),
								esc_html($match[0])
							)
						);
					} else {
						printf(
							'<span class="text-danger">%s</span>',
							sprintf(
								/* translators: 1: current PHP version, 2: required PHP version. */
								esc_html__('This plugin does not support PHP version %1$s. Please use PHP version %2$s or higher.', 'cf-geoplugin'),
								esc_html(PHP_VERSION),
								esc_html($plugin->requires_php)
							)
						);
					}
				?></li>
			</ul>
		</li>
			<?php
		}


        /**
         * Show status icon for the runtime
         *
         * @since    7.0.0
         **/
        public function cfgp_runtime_status_icon($runtime, $class = '')
		{
			$runtime = floatval($runtime);
			$class = !empty($class) ? ' ' . trim($class) : '';

			// Define thresholds and their corresponding labels and icons
			$levels = [
				['limit' => 0.1,  'label' => __('Incomparable', 'cf-geoplugin'), 'icon' => 'battery-full',        'slug' => 'incomparable'],
				['limit' => 0.5,  'label' => __('Excellent', 'cf-geoplugin'),    'icon' => 'battery-full',        'slug' => 'excellent'],
				['limit' => 0.8,  'label' => __('Perfect', 'cf-geoplugin'),      'icon' => 'battery-three-quarters', 'slug' => 'perfect'],
				['limit' => 1.2,  'label' => __('Good', 'cf-geoplugin'),         'icon' => 'battery-half',        'slug' => 'good'],
				['limit' => 1.5,  'label' => __('Weak', 'cf-geoplugin'),         'icon' => 'battery-quarter',     'slug' => 'weak'],
				['limit' => INF,  'label' => __('Bad', 'cf-geoplugin'),          'icon' => 'battery-empty',       'slug' => 'bad'],
			];


			foreach ($levels as $level) {
				if ($runtime <= $level['limit']) {
					$label = esc_html($level['label']);
					$slug = esc_attr($level['slug']);
					$icon = esc_attr($level['icon']);
					$class = esc_attr($class);
					$html  = sprintf(
						'<span class="cfa cfa-%1$s %2$s%3$s" aria-hidden="true" title="%4$s"></span> <span class="cfgp-statistic-label %2$s">%5$s</span>',
						$icon,
						$slug,
						$class,
						esc_attr($level['label']),
						$label
					);
					echo wp_kses(
						$html,
						[
							'span' => [
								'aria-hidden' => true,
								'class'       => true,
								'title'       => true,
							],
						]
					);
					break;
				}
			}
		}

        /**
         * Lookup status icon for the runtime
         *
         * @since    7.0.0
         **/
        public function cfgp_lookup_status_icon($lookup, $class = '')
        {
            if ($lookup === 'unlimited' || $lookup === 'lifetime') {
                echo '<span class="cfa cfa-check '.esc_attr($class).'" title="'.esc_attr__('UNLIMITED', 'cf-geoplugin').'"></span>';
            } elseif ($lookup == 0) {
                echo '<span class="cfa cfa-ban '.esc_attr($class).'" title="'.esc_attr__('EXPIRED', 'cf-geoplugin').'"></span>';
            } elseif ($lookup <= CFGP_LIMIT && $lookup > (CFGP_LIMIT / 2)) {
                echo '<span class="cfa cfa-hourglass-start '.esc_attr($class).'" title="'.esc_attr__('Available', 'cf-geoplugin').' '.esc_attr($lookup).'"></span>';
            } elseif ($lookup <= (CFGP_LIMIT / 2) && $lookup > (CFGP_LIMIT / 3)) {
                echo '<span class="cfa cfa-hourglass-halp '.esc_attr($class).'" title="'.esc_attr__('Available', 'cf-geoplugin').' '.esc_attr($lookup).'"></span>';
            } elseif ($lookup <= (CFGP_LIMIT / 3)) {
                echo '<span class="cfa cfa-hourglass-end '.esc_attr($class).'" title="'.esc_attr__('Available', 'cf-geoplugin').' '.esc_attr($lookup).'"></span>';
            }
        }

        public static function instance()
        {

            if (!is_admin()) {
                return;
            }
            $class    = self::class;
            $instance = CFGP_Cache::get($class);

            if (!$instance) {
                $instance = CFGP_Cache::set($class, new self());
            }

            return $instance;
        }
    }
endif;
