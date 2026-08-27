<?php

if (!defined('ABSPATH')) {
	exit;
}

class PHPVitals_Admin
{
	public function __construct()
	{
		add_action('admin_enqueue_scripts', [$this, 'enqueue_scripts']);
		add_action('admin_enqueue_scripts', [$this, 'enqueue_styles']);
		add_action('admin_menu', [$this, 'add_plugin_admin_menu']);
		add_filter('plugin_action_links_' . PHPVITALS_PLUGIN_BASENAME, [$this, 'add_action_links']);
	}

	public function enqueue_styles(): void
	{
		$screen = get_current_screen();
		if ($screen && $screen->id === 'tools_page_php-vitals') {
			$css_path = plugin_dir_path(__FILE__) . 'css/php-vitals-admin.css';
			wp_enqueue_style(
				'php-vitals',
				plugin_dir_url(__FILE__) . 'css/php-vitals-admin.css',
				[],
				file_exists($css_path) ? (string) filemtime($css_path) : PHPVITALS_VERSION,
				'all'
			);
		}
	}

	public function enqueue_scripts(): void
	{
		$screen = get_current_screen();
		if ($screen && $screen->id === 'tools_page_php-vitals') {
			wp_enqueue_script('jquery');
			wp_enqueue_script(
				'php-vitals',
				plugin_dir_url(__FILE__) . 'js/php-vitals-admin.js',
				['jquery'],
				PHPVITALS_VERSION,
				true
			);
			wp_localize_script('php-vitals', 'phpvitals', [
				'nonce' => wp_create_nonce('phpvitals_nonce'),
				'ajaxurl' => admin_url('admin-ajax.php'),
				'sharingEnabled' => (bool) get_option('phpvitals_terms_accepted'),
				'version' => PHPVITALS_VERSION,
				'gradeColors' => self::grade_colors(),
				'gradeDescriptions' => self::grade_descriptions(),
				'php_version' => PHP_VERSION,
				'advisorPromptUrl' => 'https://phpvitals.com/api/advisor-prompt',
				// Lean keys for AI clipboard report only.
				'php_ini' => [
					'memory_limit' => ini_get('memory_limit'),
					'max_execution_time' => ini_get('max_execution_time'),
					'realpath_cache_size' => ini_get('realpath_cache_size'),
					'realpath_cache_ttl' => ini_get('realpath_cache_ttl'),
					'opcache.enable' => ini_get('opcache.enable'),
					'opcache.memory_consumption' => ini_get('opcache.memory_consumption'),
					'opcache.interned_strings_buffer' => ini_get('opcache.interned_strings_buffer'),
					'opcache.max_accelerated_files' => ini_get('opcache.max_accelerated_files'),
					'opcache.revalidate_freq' => ini_get('opcache.revalidate_freq'),
					'opcache.validate_timestamps' => ini_get('opcache.validate_timestamps'),
				],
				'key_extensions' => [
					'opcache' => extension_loaded('Zend OPcache') || extension_loaded('opcache'),
					'xdebug' => extension_loaded('xdebug'),
				],
				'i18n' => [
					'saveSuccess' => __('Information saved successfully!', 'php-vitals'),
					'saveError' => __('Failed to save information', 'php-vitals'),
					'hostingRequired' => __('Please select both hosting type and cost', 'php-vitals'),
					'historyNoteSharingOn' => __('Stored locally on this site. New benchmark runs are also submitted to phpvitals.com.', 'php-vitals'),
					'historyNoteSharingOff' => __('Stored locally on this site. Enable leaderboard sharing above to also submit results to phpvitals.com.', 'php-vitals'),
					'benchmarkHistory' => __('Benchmark history', 'php-vitals'),
					'configuration' => __('Configuration', 'php-vitals'),
					'comparisonSettings' => __('Your comparison settings', 'php-vitals'),
					'shareResults' => __('Share results on the leaderboard', 'php-vitals'),
					'status' => __('Status', 'php-vitals'),
					'hostingInfo' => __('Hosting info:', 'php-vitals'),
					'configured' => __('Configured', 'php-vitals'),
					'leaderboardSharing' => __('Leaderboard sharing:', 'php-vitals'),
					'sharingEnabled' => __('Enabled', 'php-vitals'),
					'sharingDisabled' => __('Disabled', 'php-vitals'),
					'hostingType' => __('Hosting type', 'php-vitals'),
					'monthlyCost' => __('Monthly cost', 'php-vitals'),
					'editHostingInfo' => __('Edit hosting info', 'php-vitals'),
					'edit' => __('Edit', 'php-vitals'),
					'skipped' => __('Skipped', 'php-vitals'),
					'totals' => __('Totals', 'php-vitals'),
					'date' => __('Date', 'php-vitals'),
					'totalTime' => __('Total time', 'php-vitals'),
					'grade' => __('Grade', 'php-vitals'),
					'invalidTestData' => __('Error: Invalid test data received', 'php-vitals'),
					'runningPerformanceTests' => __('Running performance tests…', 'php-vitals'),
					/* translators: 1: current test number, 2: total tests, 3: test name */
					'runningTest' => __('Running test %1$s/%2$s: %3$s', 'php-vitals'),
					'unknownError' => __('Unknown error', 'php-vitals'),
					/* translators: %s: error message */
					'benchmarkError' => __('Error running benchmark: %s', 'php-vitals'),
					'invalidGradesFormat' => __('Invalid grades data format', 'php-vitals'),
					'gradesError' => __('Error getting grades', 'php-vitals'),
					'saveResultsError' => __('Failed to save benchmark results', 'php-vitals'),
					/* translators: %s: error message */
					'saveResultsErrorDetail' => __('Error saving benchmark results: %s', 'php-vitals'),
					/* translators: %s: error message */
					'errorPrefix' => __('Error: %s', 'php-vitals'),
					'promptCopied' => __('Prompt copied to clipboard.', 'php-vitals'),
					'promptCopyFailed' => __('Could not copy prompt. Check browser clipboard permissions and try again.', 'php-vitals'),
					/* translators: 1: AI tool name, 2: keyboard shortcut */
					'promptCopiedOpenTool' => __('Prompt copied. In %1$s, paste with %2$s.', 'php-vitals'),
					/* translators: 1: AI tool name, 2: keyboard shortcut */
					'pasteHint' => __('Prompt ready for %1$s — paste with %2$s.', 'php-vitals'),
					'pasteShortcutMac' => __('⌘V', 'php-vitals'),
					'pasteShortcutWin' => __('Ctrl+V', 'php-vitals'),
					/* translators: %s: benchmark grade, e.g. A+ */
					'compareResultText' => __('See how your %s stacks up on the public leaderboard.', 'php-vitals'),
					'comparedAs' => __('Compared as', 'php-vitals'),
					'notSet' => __('Not set', 'php-vitals'),
					'phpVersion' => __('PHP version', 'php-vitals'),
					/* translators: %s: percentage of servers, e.g. 83% */
					'fasterThanText' => __('Your server is faster than %s of servers.', 'php-vitals'),
					/* translators: %s: percentage of servers, e.g. 83% */
					'slowerThanText' => __('Your server is slower than %s of servers.', 'php-vitals'),
					'dismissNotice' => __('Dismiss this notice.', 'php-vitals'),
				],
			]);
		}
	}

	public function add_plugin_admin_menu(): void
	{
		add_management_page(
			__('PHP Vitals', 'php-vitals'),
			__('PHP Vitals', 'php-vitals'),
			'manage_options',
			'php-vitals',
			[$this, 'display_plugin_admin_page']
		);
	}

	public function add_action_links(array $links): array
	{
		$settings_link = [
			'<a href="' . esc_url(admin_url('admin.php?page=php-vitals')) . '">' . esc_html__('PHP Vitals', 'php-vitals') . '</a>',
		];

		return array_merge($settings_link, $links);
	}

	/**
	 * Hex colours matching phpvitals.com /api/grades Tailwind backgrounds.
	 *
	 * @return array<string, string>
	 */
	public static function grade_colors(): array
	{
		return [
			'A+' => '#16a34a',
			'A' => '#22c55e',
			'A-' => '#4ade80',
			'B+' => '#84cc16',
			'B' => '#84cc16',
			'B-' => '#a3e635',
			'C+' => '#eab308',
			'C' => '#eab308',
			'C-' => '#ca8a04',
			'D' => '#f97316',
			'E' => '#ef4444',
			'F' => '#b91c1c',
		];
	}

	public static function grade_descriptions(): array
	{
		return [
			'A+' => __('Exceptional', 'php-vitals'),
			'A' => __('Excellent', 'php-vitals'),
			'A-' => __('Excellent', 'php-vitals'),
			'B+' => __('Good', 'php-vitals'),
			'B' => __('Good', 'php-vitals'),
			'B-' => __('Good', 'php-vitals'),
			'C+' => __('Average', 'php-vitals'),
			'C' => __('Average', 'php-vitals'),
			'C-' => __('Below Average', 'php-vitals'),
			'D' => __('Below Average', 'php-vitals'),
			'E' => __('Poor', 'php-vitals'),
			'F' => __('Poor', 'php-vitals'),
		];
	}

	public static function grade_color(string $grade): string
	{
		$colors = self::grade_colors();

		return $colors[$grade] ?? '#2c3338';
	}

	/**
	 * Native WordPress plugin update URL when this plugin is behind.
	 */
	public static function get_plugin_update_url(): string
	{
		if (!current_user_can('update_plugins')) {
			return '';
		}

		$updates = get_site_transient('update_plugins');
		$file = PHPVITALS_PLUGIN_BASENAME;

		if (empty($updates->response[$file])) {
			return '';
		}

		return wp_nonce_url(
			self_admin_url('update.php?action=upgrade-plugin&plugin=' . rawurlencode($file)),
			'upgrade-plugin_' . $file
		);
	}

	public function display_plugin_admin_page(): void
	{
		if (!current_user_can('manage_options')) {
			wp_die(esc_html__('You do not have permission to access this page.', 'php-vitals'));
		}

		$tests_available = PHPVitals_Options::tests_api_available();

		include_once 'partials/php-vitals-admin-display.php';
	}
}
