<?php

if (!defined('ABSPATH')) {
	exit;
}

class PHPVitals_Ajax
{
	private float $start_time;

	/**
	 * Unslashed POST snapshot, populated after nonce verification.
	 *
	 * @var array<string, mixed>
	 */
	private array $request = [];

	public function __construct()
	{
		add_action('wp_ajax_phpvitals_run_benchmark', [$this, 'phpvitals_run_benchmark']);
		add_action('wp_ajax_phpvitals_save_results', [$this, 'phpvitals_save_results']);
		add_action('wp_ajax_phpvitals_get_grades', [$this, 'phpvitals_get_grades']);
		add_action('wp_ajax_phpvitals_save_hosting_info', [$this, 'phpvitals_save_hosting_info']);
	}

	private function verify_ajax_request(): void
	{
		check_ajax_referer('phpvitals_nonce', 'nonce');

		if (!current_user_can('manage_options')) {
			wp_send_json_error(['message' => __('Insufficient permissions', 'php-vitals')], 403);
		}

		// Safe: nonce verified above in this same function (WPCS NonceVerification).
		$this->request = wp_unslash($_POST);
	}

	/**
	 * Read a value from the verified request snapshot.
	 *
	 * @param string                          $key     POST parameter name.
	 * @param mixed                           $default Default when missing.
	 * @param 'text'|'textarea'|'int'|'float' $type    Sanitization type.
	 * @return mixed
	 */
	private function get_post_param(string $key, $default = '', string $type = 'text')
	{
		if (!array_key_exists($key, $this->request)) {
			return $default;
		}

		$value = $this->request[$key];

		switch ($type) {
			case 'int':
				return absint($value);

			case 'float':
				return (float) sanitize_text_field((string) $value);

			case 'textarea':
				return sanitize_textarea_field((string) $value);

			case 'text':
			default:
				return sanitize_text_field((string) $value);
		}
	}

	public function start_timer(): void
	{
		[$usec, $sec] = explode(' ', microtime());
		$this->start_time = ((float) $usec + (float) $sec);
	}

	public function stop_timer(): float
	{
		[$usec, $sec] = explode(' ', microtime());

		return ((float) $usec + (float) $sec) - $this->start_time;
	}

	public function phpvitals_run_benchmark(): void
	{
		$this->verify_ajax_request();

		$test_index = $this->get_post_param('test_index', 0, 'int');
		$test = PHPVitals_Tests::get_test($test_index);

		if ($test === null) {
			wp_send_json_error(['message' => __('Failed to load tests from API', 'php-vitals')]);

			return;
		}

		$iterations = $test['iterations'];

		try {
			$this->start_timer();
			for ($i = 0; $i < $iterations; $i++) {
				$test['function']();
			}
			$time = $this->stop_timer();

			$ops_per_ms = $time > 0 ? $iterations / $time / 1000 : 0;

			wp_send_json_success([
				'test_name' => $test['name'],
				'test_index' => $test_index,
				'category' => $test['category'],
				'time' => $time,
				'ops_per_ms' => $ops_per_ms,
				'iterations' => $iterations,
				'total_tests' => $test['total_tests'],
			]);
		} catch (Throwable $e) {
			wp_send_json_error([
				'message' => __('Test failed.', 'php-vitals'),
				'test_name' => $test['name'],
			]);
		}
	}

	public function phpvitals_get_grades(): void
	{
		$this->verify_ajax_request();

		$response = wp_remote_get(
			'https://phpvitals.com/api/grades',
			[
				'timeout' => 15,
				'headers' => [
					'Content-Type' => 'application/json',
				],
			]
		);

		if (is_wp_error($response)) {
			wp_send_json_error(['message' => __('Failed to get grades', 'php-vitals')]);

			return;
		}

		$body = json_decode(wp_remote_retrieve_body($response), true);
		if (!is_array($body) || !isset($body['data'])) {
			wp_send_json_error(['message' => __('Invalid grades response', 'php-vitals')]);

			return;
		}

		wp_send_json_success($body['data']);
	}

	public function phpvitals_save_results(): void
	{
		$this->verify_ajax_request();

		global $wpdb;
		$table_name = $wpdb->prefix . 'phpvitals_history';

		$total_time = $this->get_post_param('total_time', 0, 'float');
		$base_time = $this->get_post_param('base_time', 0, 'float');
		$ext_time = $this->get_post_param('ext_time', 0, 'float');
		$grade = $this->get_post_param('grade', '', 'text');

		$results_json = '';
		$output_raw = $this->get_post_param('output', '', 'textarea');
		if ($output_raw !== '') {
			$decoded = json_decode($output_raw, true);
			if (json_last_error() === JSON_ERROR_NONE && is_array($decoded)) {
				$results_json = wp_json_encode($decoded);
			}
		}

		$data = [
			'run_date' => current_time('mysql'),
			'total_time' => $total_time,
			'base_time' => $base_time,
			'ext_time' => $ext_time,
			'grade' => $grade,
			'php_version' => PHP_VERSION,
			'wp_version' => get_bloginfo('version'),
			'server_software' => isset($_SERVER['SERVER_SOFTWARE']) ? sanitize_text_field(wp_unslash($_SERVER['SERVER_SOFTWARE'])) : '',
			'memory_limit' => ini_get('memory_limit'),
			'results' => $results_json !== '' ? $results_json : '[]',
		];

		$format = ['%s', '%f', '%f', '%f', '%s', '%s', '%s', '%s', '%s', '%s'];

		// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery -- Custom plugin table; no WP API.
		$result = $wpdb->insert($table_name, $data, $format);

		if ($result === false) {
			wp_send_json_error(['message' => __('Failed to save benchmark results.', 'php-vitals')]);
		}

		$remote_payload = $data;
		$remote_payload['output'] = json_decode($results_json ?: '[]');

		if (get_option('phpvitals_terms_accepted')) {
			$hosting_info = null;
			$hosting_raw = get_option('phpvitals_hosting_info');
			if ($hosting_raw) {
				$hosting_decoded = json_decode($hosting_raw, true);
				if (is_array($hosting_decoded)) {
					$hosting_info = $hosting_decoded;
				}
			}

			wp_remote_post(
				'https://phpvitals.com/api/benchmark',
				[
					'body' => wp_json_encode([
						'php_version' => PHP_VERSION,
						'benchmark_data' => $remote_payload,
						'php_info' => PHP_VERSION,
						'type' => $hosting_info['hosting_type'] ?? null,
						'cost' => $hosting_info['hosting_cost'] ?? null,
						'total_time' => $total_time,
					]),
					'headers' => [
						'Content-Type' => 'application/json',
					],
					'timeout' => 15,
				]
			);
		}

		wp_send_json_success([
			'message' => __('Benchmark results saved successfully', 'php-vitals'),
			'grade' => $grade,
			'total_time' => $total_time,
			'run_date' => substr($data['run_date'], 0, 10),
		]);
	}

	public function phpvitals_save_hosting_info(): void
	{
		$this->verify_ajax_request();

		$hosting_type = $this->get_post_param('hosting_type', '', 'text');
		$hosting_cost = $this->get_post_param('hosting_cost', '', 'text');
		$accepted = $this->get_post_param('terms_accept', '', 'text');
		$terms_accepted = ($accepted === 'on');

		$existing_raw = get_option('phpvitals_hosting_info');
		$existing = $existing_raw ? json_decode($existing_raw, true) : null;
		if (!is_array($existing)) {
			$existing = null;
		}

		// Terms-only update when hosting already exists and fields were left blank.
		if ($hosting_type === '' || $hosting_cost === '') {
			if ($existing !== null) {
				update_option('phpvitals_terms_accepted', $terms_accepted ? 1 : 0);

				wp_send_json_success([
					'message' => __('Settings saved successfully', 'php-vitals'),
					'data' => $existing,
					'terms_accepted' => $terms_accepted,
					'hosting_type_label' => PHPVitals_Options::get_hosting_type_label((string) $existing['hosting_type']),
					'hosting_cost_label' => PHPVitals_Options::get_hosting_cost_label((string) $existing['hosting_cost']),
				]);

				return;
			}

			wp_send_json_error(['message' => __('Hosting type and cost are required', 'php-vitals')]);

			return;
		}

		$allowed_types = PHPVitals_Options::get_hosting_type_values();
		$allowed_costs = PHPVitals_Options::get_hosting_cost_values();

		if (!in_array($hosting_type, $allowed_types, true) || !in_array($hosting_cost, $allowed_costs, true)) {
			wp_send_json_error(['message' => __('Invalid hosting type or cost.', 'php-vitals')]);

			return;
		}

		$hosting_info = [
			'hosting_type' => $hosting_type,
			'hosting_cost' => $hosting_cost,
			'updated_at' => current_time('mysql'),
		];

		update_option('phpvitals_hosting_info', wp_json_encode($hosting_info));
		update_option('phpvitals_terms_accepted', $terms_accepted ? 1 : 0);

		wp_send_json_success([
			'message' => __('Hosting information and settings saved successfully', 'php-vitals'),
			'data' => $hosting_info,
			'terms_accepted' => $terms_accepted,
			'hosting_type_label' => PHPVitals_Options::get_hosting_type_label($hosting_type),
			'hosting_cost_label' => PHPVitals_Options::get_hosting_cost_label($hosting_cost),
		]);
	}
}
