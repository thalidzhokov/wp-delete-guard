<?php
/**
 * Uninstall Thalidzhokov Content Deletion Policies.
 *
 * @package TCDP
 */

defined('WP_UNINSTALL_PLUGIN') || exit;

/**
 * Remove plugin data for the current site.
 */
function tcdp_uninstall_site(): void {
	global $wpdb;

	delete_option('tcdp_settings');
	delete_option('tcdp_db_version');

	$table = $wpdb->prefix . 'tcdp_log';
	// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching, WordPress.DB.DirectDatabaseQuery.SchemaChange, PluginCheck.Security.DirectDB.UnescapedDBParameter -- uninstall drops our own table.
	$wpdb->query('DROP TABLE IF EXISTS `' . esc_sql($table) . '`');
}

if (is_multisite()) {
	$tcdp_site_ids = get_sites(['fields' => 'ids', 'number' => 0]);
	foreach ($tcdp_site_ids as $tcdp_site_id) {
		switch_to_blog((int) $tcdp_site_id);
		tcdp_uninstall_site();
		restore_current_blog();
	}
} else {
	tcdp_uninstall_site();
}
