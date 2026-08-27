<?php

if (!defined('ABSPATH')) {
	exit;
}

class PHPVitals
{
	public function activate(): void
	{
		global $wpdb;
		$table_name = $wpdb->prefix . 'phpvitals_history';
		$charset_collate = $wpdb->get_charset_collate();

		$sql = "CREATE TABLE {$table_name} (
			id bigint(20) NOT NULL AUTO_INCREMENT,
			run_date datetime NOT NULL,
			total_time float NOT NULL,
			base_time float NOT NULL DEFAULT 0,
			ext_time float NOT NULL DEFAULT 0,
			grade varchar(2) NOT NULL,
			php_version varchar(20) NOT NULL,
			wp_version varchar(20) NOT NULL,
			server_software varchar(255) NOT NULL,
			memory_limit varchar(20) NOT NULL,
			results longtext NOT NULL,
			PRIMARY KEY  (id)
		) {$charset_collate};";

		require_once ABSPATH . 'wp-admin/includes/upgrade.php';
		dbDelta($sql);

		update_option('phpvitals_db_version', PHPVITALS_DB_VERSION);
	}

	/**
	 * Remove plugin data for the current site (table, options, transients).
	 */
	public static function uninstall_for_site(): void
	{
		global $wpdb;

		$table_name = $wpdb->prefix . 'phpvitals_history';
		// phpcs:disable WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.SchemaChange, WordPress.DB.DirectDatabaseQuery.NoCaching -- Uninstall must drop plugin tables.
		$wpdb->query(
			$wpdb->prepare(
				'DROP TABLE IF EXISTS %i',
				$table_name
			)
		);
		// phpcs:enable WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.SchemaChange, WordPress.DB.DirectDatabaseQuery.NoCaching

		delete_option('phpvitals_terms_accepted');
		delete_option('phpvitals_hosting_info');
		delete_option('phpvitals_db_version');

		delete_transient('phpvitals_api_options');
		delete_transient('phpvitals_tests');
	}
}
