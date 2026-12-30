<?php
/**
 * Deleting the plugin in wp-admin runs this routine: wp eval-file uninstall.php
 * The files are a mount in CI, so only the routine is run, not the deletion.
 */

require_once ABSPATH . 'wp-admin/includes/plugin.php';

$names = array( 'kestner_backup_heartbeat_settings', 'kestner_backup_heartbeat_status' );
foreach ( $names as $name ) {
	update_option( $name, array( 'db_url' => 'https://monitor.example.com/api/push/db' ) );
}
set_site_transient( 'kestner_backup_heartbeat_release', 'none', HOUR_IN_SECONDS );

uninstall_plugin( 'kestner-backup-heartbeat/kestner-backup-heartbeat.php' );

global $wpdb;
$left = $wpdb->get_col( "SELECT option_name FROM {$wpdb->options} WHERE option_name LIKE '%kestner\\_backup\\_heartbeat%'" );
if ( $left ) {
	WP_CLI::error( 'still stored: ' . implode( ', ', $left ) );
}
WP_CLI::success( 'uninstall removes everything the plugin stored' );
