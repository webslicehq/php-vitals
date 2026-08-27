<?php

if (!defined('WPINC')) {
	exit;
}

$phpvitals_hosting_info = get_option('phpvitals_hosting_info');
$phpvitals_has_hosting_info = !empty($phpvitals_hosting_info);
$phpvitals_hosting_data = $phpvitals_has_hosting_info ? json_decode($phpvitals_hosting_info, true) : null;
$phpvitals_terms_accepted = (bool) get_option('phpvitals_terms_accepted');
$phpvitals_currency_info = PHPVitals_Options::get_currency_info();
$phpvitals_configured = $phpvitals_has_hosting_info && $phpvitals_terms_accepted;
$phpvitals_hosting_types = PHPVitals_Options::get_hosting_type_values();

?>

<div class="php-vitals-info<?php echo $phpvitals_configured ? '' : ' is-editing'; ?>">
	<div class="info-container php-vitals-card">
		<div class="php-vitals-card__header">
			<h2 class="php-vitals-card__title">
				<?php
				if ($phpvitals_has_hosting_info) {
					esc_html_e('Configuration', 'php-vitals');
				} else {
					esc_html_e('Share results on the leaderboard', 'php-vitals');
				}
				?>
			</h2>
			<button type="button" class="button-link php-vitals-edit-settings" id="edit-hosting-info">
				<?php esc_html_e('Edit', 'php-vitals'); ?>
			</button>
		</div>
		<div class="php-vitals-card__body">
		<?php if (!$phpvitals_configured) : ?>
			<p class="php-vitals-card__intro">
				<?php esc_html_e('Optional: help us compare your server with similar hosting setups on phpvitals.com.', 'php-vitals'); ?>
			</p>
		<?php endif; ?>

		<form id="unified-form" class="unified-form" data-has-hosting="<?php echo $phpvitals_has_hosting_info ? '1' : '0'; ?>">

			<div class="form-section" id="hosting-info-section" <?php echo $phpvitals_has_hosting_info ? 'style="display: none;"' : ''; ?>>
				<h3><?php esc_html_e('Hosting information', 'php-vitals'); ?></h3>
				<p><?php esc_html_e('Tell us about your hosting so we can group your results with comparable servers.', 'php-vitals'); ?></p>

				<div class="server-hosting-section">
					<div class="hosting-type-group">
						<span class="section-label"><?php esc_html_e('What type of hosting do you use?', 'php-vitals'); ?></span>
						<div class="radio-group" role="radiogroup">
							<?php foreach ($phpvitals_hosting_types as $phpvitals_type_value) : ?>
								<label class="radio-option">
									<input type="radio" name="hosting_type" value="<?php echo esc_attr($phpvitals_type_value); ?>" <?php checked($phpvitals_has_hosting_info && ($phpvitals_hosting_data['hosting_type'] ?? '') === $phpvitals_type_value); ?>>
									<span class="radio-custom" aria-hidden="true"></span>
									<span class="radio-label"><?php echo esc_html(PHPVitals_Options::get_hosting_type_label($phpvitals_type_value)); ?></span>
								</label>
							<?php endforeach; ?>
						</div>
					</div>

					<div class="hosting-cost-group">
						<span class="section-label">
							<?php
							printf(
								/* translators: %s: currency code in uppercase */
								esc_html__('What is your monthly hosting cost? (in %s)', 'php-vitals'),
								esc_html(strtoupper($phpvitals_currency_info['currency']))
							);
							?>
						</span>
						<div class="radio-group" role="radiogroup">
							<?php foreach (['1', '2', '3', '4'] as $phpvitals_cost_value) : ?>
								<label class="radio-option">
									<input type="radio" name="hosting_cost" value="<?php echo esc_attr($phpvitals_cost_value); ?>" <?php checked($phpvitals_has_hosting_info && ($phpvitals_hosting_data['hosting_cost'] ?? '') === $phpvitals_cost_value); ?>>
									<span class="radio-custom" aria-hidden="true"></span>
									<span class="radio-label"><?php echo esc_html(PHPVitals_Options::get_hosting_cost_label($phpvitals_cost_value)); ?></span>
								</label>
							<?php endforeach; ?>
						</div>
					</div>
				</div>
			</div>

			<div class="form-section">
				<h3><?php esc_html_e('Privacy and sharing', 'php-vitals'); ?></h3>
				<div class="terms-content">
					<?php if ($phpvitals_terms_accepted) : ?>
						<p><?php esc_html_e('You have accepted the Terms of Use and Privacy Policy.', 'php-vitals'); ?></p>
						<p><?php esc_html_e('Uncheck the box below to stop sharing your benchmark results with PHP Vitals.', 'php-vitals'); ?></p>
					<?php else : ?>
						<p>
							<?php
							echo wp_kses(
								sprintf(
									/* translators: %s: link to PHP Vitals website */
									__('This plugin can connect to %s to compare your benchmark results with other servers. Sharing is optional.', 'php-vitals'),
									'<a href="https://phpvitals.com" target="_blank" rel="noopener noreferrer">PHP Vitals</a>'
								),
								[
									'a' => [
										'href' => true,
										'target' => true,
										'rel' => true,
									],
								]
							);
							?>
						</p>
						<p><?php esc_html_e('When sharing is enabled, each benchmark run sends your results to PHP Vitals. No personal or site content data is collected.', 'php-vitals'); ?></p>
						<p>
							<?php
							echo wp_kses(
								sprintf(
									/* translators: 1: privacy policy link, 2: terms link */
									__('Read the %1$s and %2$s before enabling sharing.', 'php-vitals'),
									'<a href="https://phpvitals.com/privacy-policy" target="_blank" rel="noopener noreferrer">' . esc_html__('Privacy Policy', 'php-vitals') . '</a>',
									'<a href="https://phpvitals.com/terms" target="_blank" rel="noopener noreferrer">' . esc_html__('Terms of Use', 'php-vitals') . '</a>'
								),
								[
									'a' => [
										'href' => true,
										'target' => true,
										'rel' => true,
									],
								]
							);
							?>
						</p>
					<?php endif; ?>
				</div>

				<div class="terms-checkbox">
					<label>
						<input type="checkbox" id="terms-accept" name="terms_accept" <?php checked($phpvitals_terms_accepted); ?>>
						<?php esc_html_e('Share my benchmark results with PHP Vitals', 'php-vitals'); ?>
					</label>
				</div>
			</div>

			<div class="form-actions">
				<button type="submit" class="button button-primary button-large" id="submit-unified-form">
					<?php echo $phpvitals_configured ? esc_html__('Update settings', 'php-vitals') : esc_html__('Save settings', 'php-vitals'); ?>
				</button>
				<?php if ($phpvitals_configured) : ?>
					<button type="button" class="button button-secondary" id="cancel-edit"><?php esc_html_e('Cancel', 'php-vitals'); ?></button>
				<?php endif; ?>
			</div>
		</form>

		<div class="server-info-table">
			<table class="wp-list-table widefat striped info-table">
				<tbody>
					<tr>
						<th scope="row" class="info-label"><?php esc_html_e('PHP version', 'php-vitals'); ?></th>
						<td class="info-value"><?php echo esc_html(PHP_VERSION); ?></td>
					</tr>
					<tr>
						<th scope="row" class="info-label"><?php esc_html_e('PHP memory limit', 'php-vitals'); ?></th>
						<td class="info-value"><?php echo esc_html(ini_get('memory_limit')); ?></td>
					</tr>
					<tr>
						<th scope="row" class="info-label"><?php esc_html_e('WordPress version', 'php-vitals'); ?></th>
						<td class="info-value"><?php echo esc_html(get_bloginfo('version')); ?></td>
					</tr>
					<tr>
						<th scope="row" class="info-label"><?php esc_html_e('Server software', 'php-vitals'); ?></th>
						<td class="info-value"><?php echo isset($_SERVER['SERVER_SOFTWARE']) ? esc_html(sanitize_text_field(wp_unslash($_SERVER['SERVER_SOFTWARE']))) : esc_html__('N/A', 'php-vitals'); ?></td>
					</tr>
					<tr>
						<th scope="row" class="info-label"><?php esc_html_e('Server time', 'php-vitals'); ?></th>
						<td class="info-value"><?php echo esc_html(wp_date('Y-m-d H:i:s')); ?></td>
					</tr>
					<tr>
						<th scope="row" class="info-label"><?php esc_html_e('Plugin version', 'php-vitals'); ?></th>
						<td class="info-value">
							<?php echo esc_html(PHPVITALS_VERSION); ?>
							<?php
							$phpvitals_update_url = PHPVitals_Admin::get_plugin_update_url();
							if ($phpvitals_update_url !== '') :
								?>
								<a class="php-vitals-plugin-update" href="<?php echo esc_url($phpvitals_update_url); ?>"><?php esc_html_e('(Update)', 'php-vitals'); ?></a>
							<?php endif; ?>
						</td>
					</tr>
					<tr>
						<th scope="row" class="info-label"><?php esc_html_e('Leaderboard sharing', 'php-vitals'); ?></th>
						<td class="info-value" id="phpvitals-sharing-status-value">
							<?php
							if ($phpvitals_terms_accepted) {
								esc_html_e('Enabled', 'php-vitals');
							} else {
								esc_html_e('Disabled', 'php-vitals');
							}
							?>
						</td>
					</tr>
					<?php if ($phpvitals_has_hosting_info && is_array($phpvitals_hosting_data)) : ?>
						<tr>
							<th scope="row" class="info-label"><?php esc_html_e('Hosting type', 'php-vitals'); ?></th>
							<td class="info-value" id="display-hosting-type"><?php echo esc_html(PHPVitals_Options::get_hosting_type_label((string) $phpvitals_hosting_data['hosting_type'])); ?></td>
						</tr>
						<tr>
							<th scope="row" class="info-label">
								<?php
								printf(
									/* translators: %s: currency code in uppercase */
									esc_html__('Monthly cost (%s)', 'php-vitals'),
									esc_html(strtoupper($phpvitals_currency_info['currency']))
								);
								?>
							</th>
							<td class="info-value" id="display-hosting-cost"><?php echo esc_html(PHPVitals_Options::get_hosting_cost_label((string) $phpvitals_hosting_data['hosting_cost'])); ?></td>
						</tr>
					<?php endif; ?>
				</tbody>
			</table>
		</div>

		</div>
	</div>
</div>
