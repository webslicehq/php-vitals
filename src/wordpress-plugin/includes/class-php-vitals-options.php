<?php

if (!defined('ABSPATH')) {
	exit;
}

class PHPVitals_Options
{
	private const API_OPTIONS_URL = 'https://phpvitals.com/api/options';

	private const CURRENCY_MAP = [
		'en_US' => 'usd',
		'en_GB' => 'gbp',
		'en_AU' => 'aud',
		'en_NZ' => 'nzd',
		'de_DE' => 'eur',
		'fr_FR' => 'eur',
		'es_ES' => 'eur',
		'it_IT' => 'eur',
		'nl_NL' => 'eur',
	];

	private const CURRENCY_SYMBOLS = [
		'usd' => '$',
		'gbp' => '£',
		'aud' => 'A$',
		'nzd' => 'NZ$',
		'eur' => '€',
	];

	private static function hosting_type_fallback(): array
	{
		return [
			'1' => __('Shared Hosting', 'php-vitals'),
			'2' => __('VPS/Dedicated', 'php-vitals'),
			'3' => __('Self-hosted', 'php-vitals'),
			'99' => __('Other', 'php-vitals'),
		];
	}

	private static function hosting_cost_fallback(): array
	{
		return [
			'1' => __('$ (Less than $10/month)', 'php-vitals'),
			'2' => __('$$ ($10 to $20/month)', 'php-vitals'),
			'3' => __('$$$ ($20 to $50/month)', 'php-vitals'),
			'4' => __('$$$$ (More than $50/month)', 'php-vitals'),
		];
	}

	public static function get_options(): array
	{
		$cached_options = get_transient('phpvitals_api_options');

		if ($cached_options !== false && is_array($cached_options)) {
			return $cached_options;
		}

		$response = wp_remote_get(
			self::API_OPTIONS_URL,
			[
				'timeout' => 15,
				'headers' => [
					'Content-Type' => 'application/json',
				],
			]
		);

		if (is_wp_error($response)) {
			return [
				'error' => $response->get_error_message(),
			];
		}

		$body = wp_remote_retrieve_body($response);
		$response_data = json_decode($body, true);

		if (json_last_error() !== JSON_ERROR_NONE || !is_array($response_data) || !isset($response_data['data'])) {
			return [
				'error' => 'Invalid API response',
			];
		}

		$options = $response_data['data'];

		set_transient('phpvitals_api_options', $options, HOUR_IN_SECONDS);

		return $options;
	}

	public static function get_currency_info(): array
	{
		$locale = get_locale();
		$currency = 'usd';

		if (isset(self::CURRENCY_MAP[$locale])) {
			$currency = self::CURRENCY_MAP[$locale];
		} else {
			$lang = strtolower(substr($locale, 0, 2));
			foreach (self::CURRENCY_MAP as $map_locale => $map_currency) {
				if (strtolower(substr($map_locale, 0, 2)) === $lang) {
					$currency = $map_currency;
					break;
				}
			}
		}

		$options = self::get_options();
		if (!isset($options[$currency]) && isset($options['usd'])) {
			$currency = 'usd';
		}

		return [
			'currency' => $currency,
			'currency_symbol' => self::CURRENCY_SYMBOLS[$currency] ?? '$',
		];
	}

	public static function get_hosting_type_label(string $value): string
	{
		$options = self::get_options();

		if (isset($options['server_types'][$value])) {
			return (string) $options['server_types'][$value];
		}

		return self::hosting_type_fallback()[$value] ?? $value;
	}

	public static function get_hosting_cost_label(string $value): string
	{
		$options = self::get_options();
		$currency_info = self::get_currency_info();
		$currency = $currency_info['currency'];
		$currency_symbol = $currency_info['currency_symbol'];

		if (isset($options[$currency]) && is_array($options[$currency]) && count($options[$currency]) >= 3) {
			$tiers = $options[$currency];

			switch ($value) {
				case '1':
					/* translators: %s: formatted monthly cost threshold, e.g. $10 */
					return sprintf(__('$ (Less than %s/month)', 'php-vitals'), $currency_symbol . $tiers[0]);
				case '2':
					return sprintf(
						/* translators: 1: low cost, 2: high cost, e.g. $10 and $20 */
						__('$$ (%1$s to %2$s/month)', 'php-vitals'),
						$currency_symbol . $tiers[0],
						$currency_symbol . $tiers[1]
					);
				case '3':
					return sprintf(
						/* translators: 1: low cost, 2: high cost, e.g. $20 and $50 */
						__('$$$ (%1$s to %2$s/month)', 'php-vitals'),
						$currency_symbol . $tiers[1],
						$currency_symbol . $tiers[2]
					);
				case '4':
					/* translators: %s: formatted monthly cost threshold, e.g. $50 */
					return sprintf(__('$$$$ (More than %s/month)', 'php-vitals'), $currency_symbol . $tiers[2]);
			}
		}

		return self::hosting_cost_fallback()[$value] ?? $value;
	}

	public static function get_hosting_type_values(): array
	{
		return ['1', '2', '3', '99'];
	}

	public static function get_hosting_cost_values(): array
	{
		return ['1', '2', '3', '4'];
	}

	public static function tests_api_available(): bool
	{
		$cached = get_transient('phpvitals_tests');
		if ($cached !== false && is_array($cached) && !empty($cached)) {
			return true;
		}

		$response = wp_remote_get(
			'https://phpvitals.com/api/tests',
			['timeout' => 10]
		);

		if (is_wp_error($response)) {
			return false;
		}

		$body = json_decode(wp_remote_retrieve_body($response), true);

		return !empty($body['data']) && is_array($body['data']);
	}
}
