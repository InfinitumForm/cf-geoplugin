<?php

if (!defined('WPINC')) {
    exit;
}

if (!defined('ABSPATH')) {
    exit;
}

$cfgp_recovery_link    = '';
$cfgp_recovery_message = '';
$cfgp_recovery_action  = '';
$cfgp_recovery_notice  = 'notice-info';

if (isset($_POST['cfgp_recovery_action'])) {
    $cfgp_recovery_action = sanitize_key(wp_unslash($_POST['cfgp_recovery_action']));
}

if (
    isset($_SERVER['REQUEST_METHOD'])
    && $_SERVER['REQUEST_METHOD'] === 'POST'
    && current_user_can('manage_options')
    && in_array($cfgp_recovery_action, ['generate', 'revoke'], true)
    && wp_verify_nonce(
        sanitize_text_field(wp_unslash($_POST['cfgp_recovery_nonce'] ?? '')),
        CFGP_NAME . '-defender-recovery'
    )
) {
    if ($cfgp_recovery_action === 'generate') {
        $cfgp_recovery_link = CFGP_Defender::generate_recovery_link(get_current_user_id());
        $cfgp_recovery_message = $cfgp_recovery_link
            ? __('Recovery link generated successfully. Copy and store it now. It will not be shown again.', 'cf-geoplugin')
            : __('Unable to generate a recovery link. Please try again.', 'cf-geoplugin');
        $cfgp_recovery_notice = $cfgp_recovery_link ? 'notice-success' : 'notice-error';
    } elseif ($cfgp_recovery_action === 'revoke') {
        CFGP_Defender::revoke_recovery_link();
        $cfgp_recovery_message = __('Recovery link revoked.', 'cf-geoplugin');
        $cfgp_recovery_notice = 'notice-success';
    }
}

$cfgp_recovery_is_active = CFGP_Defender::has_active_recovery_link();

if (
    CFGP_U::request_bool('preview')
    && current_user_can('manage_options')
    && wp_verify_nonce(CFGP_U::request_string('nonce'), CFGP_NAME.'-defender-preview') !== false
) {
    die(wp_kses_post(wpautop(html_entity_decode(stripslashes(CFGP_Options::get('block_country_messages', '') ?? '')))));
    exit;
}

if (
    empty($cfgp_recovery_action)
    &&
    CFGP_U::request_bool('save_defender')
    && isset($_SERVER['REQUEST_METHOD'])
    && $_SERVER['REQUEST_METHOD'] === 'POST'
    && current_user_can('manage_options')
    && wp_verify_nonce(sanitize_text_field(wp_unslash($_REQUEST['nonce'] ?? '')), CFGP_NAME.'-save-defender') !== false
) {
    if (!isset($_POST['block_country'])) {
        CFGP_Options::set('block_country', '');
    }

    if (!isset($_POST['block_region'])) {
        CFGP_Options::set('block_region', '');
    }

    if (!isset($_POST['block_city'])) {
        CFGP_Options::set('block_city', '');
    }

    if (!isset($_POST['block_proxy'])) {
        CFGP_Options::set('block_proxy', 0);
    }

    if (!isset($_POST['ip_whitelist'])) {
        CFGP_Options::set('ip_whitelist', '');
    }

    $cfgp_updates = [];

    // set() sanitizes values before option hooks and storage, preserving allowed editor HTML.
    foreach (['block_ip', 'block_country', 'block_region', 'block_city', 'block_proxy', 'ip_whitelist', 'block_country_messages'] as $cfgp_field) {
        if (!isset($_POST[$cfgp_field])) {
            continue;
        }

        $cfgp_value = wp_unslash($_POST[$cfgp_field]);
        if (!is_string($cfgp_value)
            && !(is_array($cfgp_value) && in_array($cfgp_field, ['block_country', 'block_region', 'block_city'], true))) {
            continue;
        }
        $cfgp_updates[] = CFGP_Options::set($cfgp_field, $cfgp_value);
    }

    if (in_array('false', $cfgp_updates, true) !== false || count($cfgp_updates) == 0) {
        printf(
            '<div class="notice notice-error"><p>%s</p></div>',
            esc_html__('There is an error. Settings not saved.', 'cf-geoplugin')
        );
    } else {
        printf(
            '<div class="notice notice-success is-dismissible"><p>%s</p></div>',
            esc_html__('Settings saved.', 'cf-geoplugin')
        );
    }
}

$cfgp_block_country = CFGP_Options::get('block_country');

if (!empty($cfgp_block_country) && !is_array($cfgp_block_country) && preg_match('/\]|\[/', $cfgp_block_country)) {
    $cfgp_block_country = explode(']|[', $cfgp_block_country);
}

$cfgp_block_region = CFGP_Options::get('block_region');

if (!empty($cfgp_block_region) && !is_array($cfgp_block_region) && preg_match('/\]|\[/', $cfgp_block_region)) {
    $cfgp_block_region = explode(']|[', $cfgp_block_region);
}

$cfgp_block_city = CFGP_Options::get('block_city');

if (!empty($cfgp_block_city) && !is_array($cfgp_block_city) && preg_match('/\]|\[/', $cfgp_block_city)) {
    $cfgp_block_city = explode(']|[', $cfgp_block_city);
}

?>
<div class="wrap cfgp-wrap" id="<?php echo esc_attr(sanitize_text_field(wp_unslash($_GET['page'] ?? null))); ?>">
	<h1 class="wp-heading-inline"><i class="cfa cfa-lock"></i> <?php esc_html_e('Anti Spam Protection & Site Restriction', 'cf-geoplugin'); ?></h1>
    <hr class="wp-header-end">
    <div id="post">
    	<div id="poststuff" class="metabox-holder has-right-sidebar">

        	<div id="post-body">
            	<div id="post-body-content">
					<form method="post" action="<?php echo esc_url(CFGP_U::admin_url('admin.php?page=cf-geoplugin-defender&save_defender=true&nonce='.wp_create_nonce(CFGP_NAME.'-save-defender'))); ?>">
						<?php wp_nonce_field(CFGP_NAME . '-defender-recovery', 'cfgp_recovery_nonce'); ?>
                    	<div class="nav-tab-wrapper-chosen">
                        	<nav class="nav-tab-wrapper">
                            	<a href="javascript:void(0);" class="nav-tab nav-tab-active" data-id="#defender-settings"><i class="cfa cfa-wrench"></i><span class="label"> <?php esc_html_e('General Defender Settings', 'cf-geoplugin'); ?></span></a>
                                <a href="javascript:void(0);" class="nav-tab" data-id="#defender-settings-page"><i class="cfa cfa-file"></i><span class="label"> <?php esc_html_e('Defender page', 'cf-geoplugin'); ?></span></a>
                                <a href="<?php echo esc_url(CFGP_U::admin_url('admin.php?page=cf-geoplugin-defender&preview=true&nonce=' . wp_create_nonce(CFGP_NAME.'-defender-preview'))); ?>" class="nav-tab" target="_blank"><i class="cfa cfa-desktop"></i><span class="label"> <?php esc_html_e('Preview', 'cf-geoplugin'); ?></span></a>
                            </nav>
                            
                            <div class="cfgp-tab-panel cfgp-tab-panel-active" id="defender-settings">
                            	<p>
									<?php esc_html_e('With Anti-Spam Protection you can block access from specific IPs, countries, states, and cities. Location names are not case-sensitive, but they must be entered correctly in English. These rules can affect public pages and WordPress administration, and location detection may be approximate, so test the whitelist and recovery link before relying on them.', 'cf-geoplugin'); ?>
								</p>

                                
                                <div class="nav-tab-wrapper-chosen cfgp-country-region-city-multiple-form">
                                    <nav class="nav-tab-wrapper">
                                        <a href="javascript:void(0);" class="nav-tab nav-tab-active" data-id="#ip-restriction"><i class="cfa cfa-shield"></i><span class="label"> <?php esc_html_e('IP Restriction', 'cf-geoplugin'); ?></span></a>
                                        <a href="javascript:void(0);" class="nav-tab" data-id="#location-restriction"><i class="cfa cfa-globe"></i><span class="label"> <?php esc_html_e('Location Restriction', 'cf-geoplugin'); ?></span></a>
										<a href="javascript:void(0);" class="nav-tab" data-id="#proxy-restriction"><i class="cfa cfa-sitemap"></i><span class="label"> <?php esc_html_e('Proxy Restriction', 'cf-geoplugin'); ?></span></a>
										<a href="javascript:void(0);" class="nav-tab" data-id="#whitelist"><i class="cfa cfa-list"></i><span class="label"> <?php esc_html_e('Whitelist', 'cf-geoplugin'); ?></span></a>
                                    </nav>
                                    <div class="cfgp-tab-panel cfgp-tab-panel-active" id="ip-restriction">
                                    	<div class="cfgp-form-group">
                                            <label for="block_ip"><?php esc_html_e('IP addresses separated by commas or new lines', 'cf-geoplugin'); ?>:</label>
                                            <textarea class="form-control" id="block_ip" name="block_ip" rows="5" style="min-height:115px"><?php echo wp_kses_post(CFGP_Options::get('block_ip', '')); ?></textarea>
                                        </div>
                                    </div>
                                    <div class="cfgp-tab-panel" id="location-restriction">
                                    	<div class="cfgp-form-group">
                                            <label for="block_country"><?php esc_html_e('Choose Countries', 'cf-geoplugin'); ?>:</label>
											<?php
                                                CFGP_Form::select_countries(
                                                    [
                                                        'name' => 'block_country',
                                                        'id'   => 'block_country',
                                                    ],
                                                    $cfgp_block_country,
                                                    true
                                                );
											?>
                                            <br>
                                            <button type="button" class="button cfgp-select-all" data-target="block_country"><object data="<?php echo esc_url(CFGP_ASSETS . '/images/select.svg'); ?>" width="10" height="10"></object> <?php esc_attr_e('Select/Deselect all', 'cf-geoplugin'); ?></button>
                                        </div>
										<div class="cfgp-form-group">
                                            <label for="block_region"><?php esc_html_e('Choose Region', 'cf-geoplugin'); ?>:</label>
                                            <?php
												CFGP_Form::select_regions(
													[
														'name'         => 'block_region',
														'id'           => 'block_region',
														'country_code' => $cfgp_block_country,
													],
													$cfgp_block_region,
													true
												);
											?>
											<!-- br>
                                            <button type="button" class="button cfgp-select-all" data-target="block_region"><object data="<?php echo esc_url(CFGP_ASSETS . '/images/select.svg'); ?>" width="10" height="10"></object> <?php esc_attr_e('Select/Deselect all', 'cf-geoplugin'); ?></button -->
                                        </div>
										<div class="cfgp-form-group">
                                            <label for="block_city"><?php esc_html_e('Choose Cities', 'cf-geoplugin'); ?>:</label>
                                            <?php
												CFGP_Form::select_cities(
													[
														'name'         => 'block_city',
														'id'           => 'block_city',
														'country_code' => $cfgp_block_country,
													],
													$cfgp_block_city,
													true
												);
											?>
											<!-- br>
                                            <button type="button" class="button cfgp-select-all" data-target="block_city"><object data="<?php echo esc_url(CFGP_ASSETS . '/images/select.svg'); ?>" width="10" height="10"></object> <?php esc_attr_e('Select/Deselect all', 'cf-geoplugin'); ?></button -->
                                        </div>
                                    </div>
									<div class="cfgp-tab-panel" id="proxy-restriction">
										<div class="cfgp-form-group">
											<p><?php esc_html_e('Protect your site from unwanted visitors using proxies and VPNs with just one click.', 'cf-geoplugin'); ?></p>
											<div class="cfgp-form-group-checkboxes">
												<?php
													CFGP_Form::radio(
														[
															1 => esc_html__('Block Proxy', 'cf-geoplugin'),
															0 => esc_html__('Do not block Proxy', 'cf-geoplugin'),
														],
														[
															'name' => 'block_proxy',
															'id'   => 'block_proxy_enable',
														],
														CFGP_Options::get('block_proxy', 0)
													);
												?>
											</div>
										</div>
									</div>
									<div class="cfgp-tab-panel" id="whitelist">
                                    	<div class="cfgp-form-group">
                                            <label for="ip_whitelist"><?php esc_html_e('Enter the IP addresses you want to whitelist and separate them with a comma or a new line', 'cf-geoplugin'); ?>:</label>
                                            <textarea class="form-control" id="ip_whitelist" name="ip_whitelist" rows="5" style="min-height:115px"><?php echo wp_kses_post(CFGP_Options::get('ip_whitelist', '')); ?></textarea>
                                        </div>
                                    </div>
                                 </div>
								 

								<?php if (CFGP_Options::get('enable_spam_ip')) : ?>
									<p>
										<strong>
											<?php echo wp_kses_post(sprintf(
												/* translators: %s: link to disable the blacklist check in plugin settings. */
												__('Automatic IP Address Blacklist Check is enabled. All of these IPs come from a trusted source, and most of them are bots and crawlers. Blacklisted IPs will be automatically recognized and blocked. If you don’t want this kind of protection, %s.', 'cf-geoplugin'),
												'<a href="' . esc_url(admin_url('admin.php?page=cf-geoplugin-settings')) . '#spam-protection">'
													. esc_html__('disable it in the plugin settings', 'cf-geoplugin')
												. '</a>'
											)); ?>
										</strong>
									</p>
								<?php else : ?>
									<p>
										<strong>
											<?php echo wp_kses_post(sprintf(
												/* translators: %s: link to enable the blacklist check in plugin settings. */
												__('Automatic IP Address Blacklist Check is NOT enabled. If you want additional protection, %s.', 'cf-geoplugin'),
												'<a href="' . esc_url(admin_url('admin.php?page=cf-geoplugin-settings')) . '#spam-protection">'
													. esc_html__('enable it in the settings', 'cf-geoplugin')
												. '</a>'
											)); ?>
										</strong>
									</p>
								<?php endif; ?>

                                <hr>
                                <h2><?php esc_html_e('Recovery Login', 'cf-geoplugin'); ?></h2>
                                <p><?php esc_html_e('Generate a one-time link that can open only the WordPress login page for 15 minutes after it is used. The token is shown only once and is never stored in plain text.', 'cf-geoplugin'); ?></p>
                                <p><strong><?php esc_html_e('Recovery link status:', 'cf-geoplugin'); ?></strong> <?php echo esc_html($cfgp_recovery_is_active ? __('Active', 'cf-geoplugin') : __('Not generated', 'cf-geoplugin')); ?></p>
                                <p>
                                    <button type="submit" class="button" name="cfgp_recovery_action" value="generate"><?php esc_html_e('Generate Recovery Link', 'cf-geoplugin'); ?></button>
                                    <button type="submit" class="button" name="cfgp_recovery_action" value="revoke" onclick="return window.confirm('<?php echo esc_attr__('Revoke the current recovery link?', 'cf-geoplugin'); ?>');"><?php esc_html_e('Revoke Recovery Link', 'cf-geoplugin'); ?></button>
                                </p>
                                <?php if (!empty($cfgp_recovery_message)) : ?>
                                    <div class="notice <?php echo esc_attr($cfgp_recovery_notice); ?> inline"><p><?php echo esc_html($cfgp_recovery_message); ?></p></div>
                                <?php endif; ?>
                                <?php if (!empty($cfgp_recovery_link)) : ?>
                                    <p><label for="cfgp-recovery-link"><strong><?php esc_html_e('Save this link in a secure place. It cannot be shown again.', 'cf-geoplugin'); ?></strong></label></p>
                                    <p>
                                        <input type="text" id="cfgp-recovery-link" class="large-text code" readonly value="<?php echo esc_attr($cfgp_recovery_link); ?>">
                                        <button type="button" class="button" id="cfgp-copy-recovery-link"><?php esc_html_e('Copy Recovery Link', 'cf-geoplugin'); ?></button>
                                    </p>
                                    <script>
                                    (function () {
                                        var button = document.getElementById('cfgp-copy-recovery-link');
                                        var input = document.getElementById('cfgp-recovery-link');

                                        if (!button || !input) { return; }

                                        button.addEventListener('click', function () {
                                            var copied = function () {
                                                button.textContent = '<?php echo esc_js(__('Copied!', 'cf-geoplugin')); ?>';
                                            };
                                            var fallback = function () {
                                                input.focus();
                                                input.select();
                                                input.setSelectionRange(0, input.value.length);
                                                if (document.execCommand('copy')) { copied(); }
                                            };

                                            if (navigator.clipboard && window.isSecureContext) {
                                                navigator.clipboard.writeText(input.value).then(copied, fallback);
                                            } else {
                                                fallback();
                                            }
                                        });
                                    }());
                                    </script>
                                <?php endif; ?>

								<p style="color:#cc0000;">
									<?php esc_html_e('These options will remove all your content, templates, and designs, and display custom messages to your visitors.', 'cf-geoplugin'); ?>
								</p>

								<?php submit_button(); ?>

                            </div>
                            
                            <div class="cfgp-tab-panel" id="defender-settings-page">
                            	<p><?php esc_html_e('Message that is displayed to a blocked visitor (HTML allowed)', 'cf-geoplugin'); ?>:</p>
                                <div class="cfgp-form-group">
                                    <?php
                                         $settings = [ 'textarea_name' => 'block_country_messages', 'editor_height' => 450, 'textarea_rows' => 30 ];
$cfgp_block_country_messages                            = html_entity_decode(trim(CFGP_Options::get('block_country_messages', '') ?? ''));

if (empty($cfgp_block_country_messages)) {
    $cfgp_messages = '<h1>Error</h1>
<h3>404 - Page not found</h3>
<p>We could not find the above page on our servers.</p>
<p>NOTE: This option is not saved!</p>';
    wp_editor($cfgp_messages, 'block_country_messages', $settings);
} else {
    wp_editor($cfgp_block_country_messages, 'block_country_messages', $settings);
}
?>
                                </div>
                                <?php submit_button(); ?>                           
                            </div>
                            
                    	</div>
                    </form>
                </div>
            </div>
			
			<div class="inner-sidebar" id="<?php echo esc_attr(CFGP_NAME); ?>-defender-sidebar">
				<div id="side-sortables" class="meta-box-sortables ui-sortable">
					<?php do_action('cfgp/page/defender/sidebar'); ?>
				</div>
			</div>
			
            <br class="clear">
        </div>
    </div>
</div>
