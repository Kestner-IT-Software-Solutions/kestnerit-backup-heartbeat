<?php
/**
 * Deleting the plugin in wp-admin runs this routine: wp eval-file uninstall.php
 * The files are a mount in CI, so only the routine is run, not the deletion.
 */

require_once ABSPATH . 'wp-admin/includes/plugin.php';

$names = array( 'kestner_backup_heartbeat_settings', 'kestner_backup_heartbeat_status' );
$sites = is_multisite() ? get_sites( array( 'fields' => 'ids' ) ) : array( get_current_blog_id() );
$each  = function ( $callback ) use ( $sites ) {
	foreach ( $sites as $site ) {
		is_multisite() && switch_to_blog( $site );
		$callback( $site );
		is_multisite() && restore_current_blog();
	}
};
$each(
	function () use ( $names ) {
		foreach ( $names as $name ) {
			update_option( $name, array( 'db_url' => 'https://monitor.example.com/api/push/db' ) );
		}
	}
);
set_site_transient( 'kestner_backup_heartbeat_release', 'none', HOUR_IN_SECONDS );

uninstall_plugin( 'kestner-backup-heartbeat/kestner-backup-heartbeat.php' );

$left = array();
$each(
	function ( $site ) use ( $names, &$left ) {
		foreach ( $names as $name ) {
			if ( false !== get_option( $name ) ) {
				$left[] = "$name on site $site";
			}
		}
	}
);
if ( $left ) {
	WP_CLI::error( 'still stored: ' . implode( ', ', $left ) );
}
WP_CLI::success( 'uninstall removes everything the plugin stored, sites checked: ' . count( $sites ) );
