<?php

if (!defined('WPINC')) {
	exit;
}

global $wpdb;

$phpvitals_history_table = $wpdb->prefix . 'phpvitals_history';
// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching -- Custom plugin table; no WP API.
$phpvitals_table_exists = $wpdb->get_var($wpdb->prepare('SHOW TABLES LIKE %s', $phpvitals_history_table)) === $phpvitals_history_table;
$phpvitals_results = [];

if ($phpvitals_table_exists) {
	$phpvitals_results = $wpdb->get_results( // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching -- Custom plugin table; no WP API.
		$wpdb->prepare(
			'SELECT run_date, total_time, grade FROM %i ORDER BY run_date DESC LIMIT 15',
			$phpvitals_history_table
		),
		ARRAY_A
	);
}

$phpvitals_hosting_info = get_option('phpvitals_hosting_info');
$phpvitals_has_hosting_info = !empty($phpvitals_hosting_info);

?>

<div class="php-vitals-admin">
	<div class="wrap">
		<?php if (empty($tests_available)) : ?>
			<?php
			wp_admin_notice(
				__('Unable to load benchmark tests from phpvitals.com. Check your server can make outbound HTTPS requests, then reload this page.', 'php-vitals'),
				[
					'type' => 'error',
					'dismissible' => true,
					'id' => 'phpvitals-tests-unavailable',
				]
			);
			?>
		<?php endif; ?>

		<div id="phpvitals-notices" class="phpvitals-notices" aria-live="polite"></div>

		<div class="benchmark-layout">
			<div class="main-content">
				<div class="system-info">
					<div class="php-vitals-block-head">
						<span class="php-vitals-mark" aria-hidden="true">
							<svg viewBox="0 0 61 60" width="40" height="40" fill="none" xmlns="http://www.w3.org/2000/svg">
								<path d="M31.2268 43.4639L31.2844 43.6407C31.6066 44.5047 32.4093 45.1079 33.341 45.1671C34.3349 45.2299 35.2611 44.6604 35.6535 43.7452L40.6174 32.1622H50.011L48.591 46.7383C48.4053 48.6418 46.8054 50.0938 44.8928 50.0938H12.9162C10.7217 50.0938 9.0045 48.2018 9.21702 46.0176L10.5666 32.1622H20.2434L20.4162 32.1553C21.2753 32.0923 22.0386 31.5634 22.3938 30.7686L25.5676 23.6612L31.2268 43.4639ZM48.0842 9.90631C50.2789 9.90631 51.9951 11.7982 51.7825 13.9825L50.47 27.4542H39.0657C38.1242 27.4543 37.2726 28.0147 36.9016 28.8799L33.9338 35.8047L28.3196 16.1514C28.0477 15.2001 27.2098 14.5205 26.2229 14.4503C25.2975 14.3845 24.4254 14.8677 23.9875 15.6729L23.9065 15.838L18.717 27.4542H11.0256L12.4084 13.2618C12.594 11.3583 14.1942 9.90652 16.1067 9.90631H48.0842Z" fill="#38BDF9"/>
							</svg>
						</span>
						<div class="php-vitals-block-head__text">
							<h1 class="php-vitals-block-title"><?php esc_html_e('PHP Vitals — Performance Test', 'php-vitals'); ?></h1>
							<p class="description php-vitals-page-intro">
								<?php esc_html_e('Run PHP performance tests and see how your hosting compares.', 'php-vitals'); ?>
							</p>
						</div>
					</div>
					<div class="results-summary-top">
						<div class="timer-score">
							<div class="benchmark-controls">
								<button id="runBenchmark" class="button button-primary button-large" type="button" <?php disabled(empty($tests_available)); ?>>
									<?php esc_html_e('Run Benchmark', 'php-vitals'); ?>
								</button>
							</div>
							<div class="timer-container">
								<div id="loading" class="loading" style="display: none;">
									<span class="spinner is-active" aria-hidden="true"></span>
									<?php esc_html_e('Running performance tests…', 'php-vitals'); ?>
								</div>
							</div>
						</div>
						<div class="grade-container" aria-live="polite">
							<span id="gradeDisplay" class="grade-display">--</span>
							<span id="gradeDescription" class="grade-description"></span>
						</div>
					</div>
					<div
						id="gradeScale"
						class="grade-scale"
						role="img"
						aria-label="<?php esc_attr_e('Grade scale from A+ to F. The marker shows the exact rank.', 'php-vitals'); ?>"
					>
						<div class="grade-scale-rail" aria-hidden="true">
							<span class="grade-scale-line"></span>
							<span id="gradeScaleMarker" class="grade-scale-marker" hidden></span>
						</div>
						<div class="grade-scale-labels">
							<span class="grade-scale-label grade-scale-label--start"><?php esc_html_e('A+', 'php-vitals'); ?></span>
							<span class="grade-scale-label grade-scale-label--end"><?php esc_html_e('F', 'php-vitals'); ?></span>
						</div>
					</div>
					<div class="brand-logo" aria-hidden="true">
						<svg class="asterisk" width="769" height="768" viewBox="0 0 769 768" fill="none" xmlns="http://www.w3.org/2000/svg">
							<path d="M709.136 230.105L384.375 381.543M384.375 381.543L59.6153 532.982M384.375 381.543L721.099 504.101M384.375 381.543L47.6523 258.986M384.375 381.543L535.814 706.304M384.375 381.543L232.937 56.7832M384.375 381.543L261.818 718.267M384.375 381.543L506.933 44.8203" stroke="#CED6DE" stroke-opacity="0.2" stroke-width="76.7857" stroke-linecap="round" stroke-linejoin="round"/>
						</svg>
					</div>

				<div id="resultsFollowup" class="results-followup is-collapsed">
					<div class="results-followup-card results-followup-card--compare">
						<div class="php-vitals-card__header">
							<h2 class="results-followup-title"><?php esc_html_e('Compare your result', 'php-vitals'); ?></h2>
						</div>
						<div class="php-vitals-card__body">
							<p class="results-followup-text" id="compareResultText">
								<?php esc_html_e('See how your grade stacks up on the public leaderboard.', 'php-vitals'); ?>
							</p>
							<a
								class="button button-secondary results-followup-cta"
								href="https://phpvitals.com"
								target="_blank"
								rel="noopener noreferrer"
							>
								<?php esc_html_e('View leaderboard on phpvitals.com', 'php-vitals'); ?>
								<span class="results-followup-cta-arrow" aria-hidden="true">→</span>
							</a>
						</div>
					</div>

					<div class="results-followup-card results-followup-card--ai" id="aiAnalysisPanel">
						<div class="php-vitals-card__header">
							<h2 class="results-followup-title"><?php esc_html_e('Get optimization ideas from an AI assistant', 'php-vitals'); ?></h2>
						</div>
						<div class="php-vitals-card__body">
							<p class="results-followup-text">
								<?php esc_html_e('We build a prompt containing your full benchmark results and server configuration.', 'php-vitals'); ?>
							</p>
						<ol class="ai-steps">
							<li>
								<span class="ai-step-num" aria-hidden="true">1</span>
								<span class="ai-step-text"><?php esc_html_e('Pick an assistant below. The prompt is copied to your clipboard and the chat opens in a new tab.', 'php-vitals'); ?></span>
							</li>
							<li>
								<span class="ai-step-num" aria-hidden="true">2</span>
								<span class="ai-step-text"><?php esc_html_e('Paste it into the chat and send.', 'php-vitals'); ?></span>
							</li>
						</ol>
						<div class="ai-tool-links" role="group" aria-label="<?php esc_attr_e('Copy prompt and open AI tool', 'php-vitals'); ?>">
							<button type="button" class="button button-secondary ai-tool-link" id="openChatGpt" data-ai-tool="chatgpt">
								<svg class="ai-tool-icon ai-tool-icon--chatgpt" viewBox="0 0 24 24" width="16" height="16" aria-hidden="true" focusable="false">
									<path fill="currentColor" d="M22.282 9.821a5.985 5.985 0 0 0-.516-4.91 6.046 6.046 0 0 0-6.51-2.9A6.065 6.065 0 0 0 4.981 4.18a5.985 5.985 0 0 0-3.998 2.9 6.046 6.046 0 0 0 .743 7.097 5.98 5.98 0 0 0 .51 4.911 6.051 6.051 0 0 0 6.515 2.9A5.985 5.985 0 0 0 13.26 24a6.056 6.056 0 0 0 5.772-4.206 5.99 5.99 0 0 0 3.997-2.9 6.056 6.056 0 0 0-.747-7.073zM13.26 22.43a4.476 4.476 0 0 1-2.876-1.04l.141-.081 4.779-2.758a.795.795 0 0 0 .392-.681v-6.737l2.02 1.168a.071.071 0 0 1 .038.052v5.583a4.504 4.504 0 0 1-4.494 4.494zM3.6 18.304a4.47 4.47 0 0 1-.535-3.014l.142.085 4.783 2.759a.771.771 0 0 0 .78 0l5.843-3.369v2.332a.08.08 0 0 1-.033.062L9.74 19.95a4.5 4.5 0 0 1-6.14-1.646zM2.34 7.896a4.485 4.485 0 0 1 2.366-1.973V11.6a.766.766 0 0 0 .388.676l5.815 3.355-2.02 1.168a.076.076 0 0 1-.071 0l-4.83-2.786A4.504 4.504 0 0 1 2.34 7.872zm16.597 3.855l-5.833-3.387L15.119 7.2a.076.076 0 0 1 .071 0l4.83 2.791a4.494 4.494 0 0 1-.676 8.105v-5.678a.79.79 0 0 0-.387-.677zm2.01-3.023l-.141-.085-4.774-2.782a.776.776 0 0 0-.785 0L9.409 9.23V6.897a.066.066 0 0 1 .028-.061l4.83-2.787a4.5 4.5 0 0 1 6.68 4.66zm-12.64 4.135l-2.02-1.164a.08.08 0 0 1-.038-.057V6.075a4.5 4.5 0 0 1 7.375-3.453l-.142.08L8.704 5.46a.795.795 0 0 0-.393.681zm1.097-2.365l2.602-1.5 2.607 1.5v2.999l-2.597 1.5-2.607-1.5z"/>
								</svg>
								<span><?php esc_html_e('ChatGPT', 'php-vitals'); ?></span>
							</button>
							<button type="button" class="button button-secondary ai-tool-link" id="openClaude" data-ai-tool="claude">
								<svg class="ai-tool-icon ai-tool-icon--claude" viewBox="0 0 24 24" width="16" height="16" aria-hidden="true" focusable="false">
									<path fill="currentColor" d="M17.304 3.541h-3.672l6.696 16.918H24zm-10.608 0L0 20.459h3.744l1.369-3.553h7.005l1.37 3.553h3.744L10.536 3.541zm-.371 10.223 2.291-5.946 2.292 5.946z"/>
								</svg>
								<span><?php esc_html_e('Claude', 'php-vitals'); ?></span>
							</button>
							<button type="button" class="button button-secondary ai-tool-link" id="openPerplexity" data-ai-tool="perplexity">
								<svg class="ai-tool-icon ai-tool-icon--perplexity" viewBox="0 0 24 24" width="16" height="16" aria-hidden="true" focusable="false">
									<path fill="currentColor" d="M4.46 0h3.168v7.325H4.46zm11.912 0h3.168v7.325h-3.168zM0 10.838h24v2.324H0zm4.46 5.837h3.168V24H4.46zm11.912 0h3.168V24h-3.168zM9.084 4.768h5.832v2.557H9.084zm0 11.907h5.832v2.557H9.084z"/>
								</svg>
								<span><?php esc_html_e('Perplexity', 'php-vitals'); ?></span>
							</button>
							<button type="button" class="button button-secondary ai-tool-link" id="openGemini" data-ai-tool="gemini">
								<svg class="ai-tool-icon ai-tool-icon--gemini" viewBox="0 0 24 24" width="16" height="16" aria-hidden="true" focusable="false">
									<path fill="url(#phpvitals-gemini-grad)" d="M12 2c0 5.523-4.477 10-10 10 5.523 0 10 4.477 10 10 0-5.523 4.477-10 10-10-5.523 0-10-4.477-10-10z"/>
									<defs>
										<linearGradient id="phpvitals-gemini-grad" x1="2" y1="2" x2="22" y2="22" gradientUnits="userSpaceOnUse">
											<stop stop-color="#4285F4"/>
											<stop offset=".33" stop-color="#9B72CB"/>
											<stop offset=".66" stop-color="#D96570"/>
											<stop offset="1" stop-color="#D96570"/>
										</linearGradient>
									</defs>
								</svg>
								<span><?php esc_html_e('Gemini', 'php-vitals'); ?></span>
							</button>
						</div>
						<p class="ai-copy-alt">
							<?php
							echo wp_kses(
								sprintf(
									/* translators: %s: "copy the prompt" button label */
									__('Or %s to use somewhere else.', 'php-vitals'),
									'<button type="button" class="results-followup-link" id="copyAiPrompt">' . esc_html__('copy the prompt', 'php-vitals') . '</button>'
								),
								[
									'button' => [
										'type' => true,
										'class' => true,
										'id' => true,
									],
								]
							);
							?>
						</p>
						<p class="description ai-analysis-paste-hint" id="aiPasteHint" hidden></p>
						</div>
					</div>
				</div>

				<div id="results"<?php echo empty($tests_available) ? ' class="is-collapsed"' : ''; ?>>
					<table class="wp-list-table widefat striped test-results-table" id="testResultsTable">
						<thead>
							<tr>
								<th scope="col"><?php esc_html_e('Test name', 'php-vitals'); ?></th>
								<th scope="col"><?php esc_html_e('Time', 'php-vitals'); ?></th>
								<th scope="col"><?php esc_html_e('Op/ms', 'php-vitals'); ?></th>
							</tr>
						</thead>
						<tbody>
							<?php
							$phpvitals_test_names = $tests_available ? PHPVitals_Tests::get_test_names() : [];
							foreach ($phpvitals_test_names as $phpvitals_test_index => $phpvitals_test_name) :
								?>
								<tr data-test-index="<?php echo esc_attr((string) $phpvitals_test_index); ?>">
									<td><?php echo esc_html($phpvitals_test_name); ?></td>
									<td class="test-time">&mdash;</td>
									<td class="test-ops">&mdash;</td>
								</tr>
							<?php endforeach; ?>
						</tbody>
						<tfoot></tfoot>
					</table>
				</div>
				</div>
			</div>

			<div class="sidebar">
				<?php include __DIR__ . '/php-vitals-info.php'; ?>

				<?php if (!empty($phpvitals_results)) : ?>
					<div id="benchmarkHistory" class="benchmark-history php-vitals-card<?php echo $phpvitals_has_hosting_info ? '' : ' is-collapsed'; ?>">
						<div class="php-vitals-card__header">
							<h2 class="php-vitals-card__title"><?php esc_html_e('Benchmark history', 'php-vitals'); ?></h2>
						</div>
						<div class="php-vitals-card__body">
						<table class="wp-list-table widefat striped history-table">
							<thead>
								<tr>
									<th scope="col"><?php esc_html_e('Date', 'php-vitals'); ?></th>
									<th scope="col"><?php esc_html_e('Total time', 'php-vitals'); ?></th>
									<th scope="col"><?php esc_html_e('Grade', 'php-vitals'); ?></th>
								</tr>
							</thead>
							<tbody id="historyTableBody">
								<?php foreach ($phpvitals_results as $phpvitals_result) : ?>
									<tr>
										<td><?php echo esc_html(substr($phpvitals_result['run_date'], 0, 10)); ?></td>
										<td><?php echo esc_html(number_format((float) $phpvitals_result['total_time'], 2, '.', '')); ?></td>
										<td class="grade-history" style="color: <?php echo esc_attr(PHPVitals_Admin::grade_color((string) $phpvitals_result['grade'])); ?>">
											<?php echo esc_html($phpvitals_result['grade']); ?>
										</td>
									</tr>
								<?php endforeach; ?>
							</tbody>
						</table>
						</div>
					</div>
				<?php endif; ?>
			</div>
		</div>
	</div>
</div>
