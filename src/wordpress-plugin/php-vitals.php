<?php

/**
 * Plugin Name: PHP Vitals
 * Plugin URI: https://phpvitals.com
 * Description: Benchmark your PHP performance, identify potential areas for optimization and see how your hosting ranks.
 * Version: 1.6.3
 * Requires at least: 6.4
 * Requires PHP: 7.4
 * Author: Webslice
 * Author URI: https://webslice.com
 * License: GPL v2 or later
 * License URI: https://www.gnu.org/licenses/gpl-2.0.html
 * Text Domain: php-vitals
 * Domain Path: /languages
 */

if (!defined("WPINC")) {
	exit();
}

define("PHPVITALS_VERSION", "1.6.3");
define("PHPVITALS_DB_VERSION", "1.6.3");
define("PHPVITALS_PLUGIN_DIR", plugin_dir_path(__FILE__));
define("PHPVITALS_PLUGIN_URL", plugin_dir_url(__FILE__));
define("PHPVITALS_PLUGIN_BASENAME", plugin_basename(__FILE__));

require_once PHPVITALS_PLUGIN_DIR . "includes/class-php-vitals.php";
require_once PHPVITALS_PLUGIN_DIR . "includes/class-php-vitals-options.php";
require_once PHPVITALS_PLUGIN_DIR . "admin/class-php-vitals-admin.php";
require_once PHPVITALS_PLUGIN_DIR . "includes/class-php-vitals-ajax.php";
require_once PHPVITALS_PLUGIN_DIR . "includes/class-php-vitals-tests.php";

register_activation_hook(__FILE__, function () {
	$plugin = new PHPVitals();
	$plugin->activate();
});

/**
 * Bundled translations ship as MO files only.
 *
 * @param string $format Preferred translation file format.
 * @param string $domain Text domain.
 * @return string
 */
function phpvitals_translation_file_format(string $format, string $domain): string
{
	if ('php-vitals' === $domain) {
		return 'mo';
	}

	return $format;
}
add_filter('translation_file_format', 'phpvitals_translation_file_format', 10, 2);

/**
 * Clear a failed early JIT load so translations can load on init.
 */
function phpvitals_reset_failed_textdomain(): void
{
	global $l10n;

	if (isset($l10n['php-vitals']) && $l10n['php-vitals'] instanceof NOOP_Translations) {
		unset($l10n['php-vitals']);
	}
}
add_action('init', 'phpvitals_reset_failed_textdomain', 0);

function phpvitals_init(): void
{
	new PHPVitals_Admin();
	new PHPVitals_Ajax();

	$installed_db = get_option("phpvitals_db_version", "");
	if (version_compare($installed_db, PHPVITALS_DB_VERSION, "<")) {
		$plugin = new PHPVitals();
		$plugin->activate();
	}
}
add_action('init', 'phpvitals_init');
