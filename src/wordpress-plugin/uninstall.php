<?php

if (!defined('WP_UNINSTALL_PLUGIN')) {
	exit;
}

$phpvitals_plugin_dir = dirname(__FILE__);
require_once $phpvitals_plugin_dir . '/includes/class-php-vitals.php';

if (is_multisite()) {
	$phpvitals_site_ids = get_sites(
		[
			'fields' => 'ids',
			'number' => 0,
		]
	);

	foreach ($phpvitals_site_ids as $phpvitals_site_id) {
		switch_to_blog((int) $phpvitals_site_id);
		PHPVitals::uninstall_for_site();
		restore_current_blog();
	}
} else {
	PHPVitals::uninstall_for_site();
}
