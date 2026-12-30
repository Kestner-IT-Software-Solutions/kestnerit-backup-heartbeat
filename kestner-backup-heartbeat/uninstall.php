<?php
/**
 * Remove everything the plugin stored.
 *
 * @package Kestner_Backup_Heartbeat
 */

defined( 'WP_UNINSTALL_PLUGIN' ) || exit;

$kestner_backup_heartbeat_sites = is_multisite() ? get_sites(
	array(
		'fields' => 'ids',
		'number' => 0,
	)
) : array( get_current_blog_id() );

foreach ( $kestner_backup_heartbeat_sites as $kestner_backup_heartbeat_site ) {
	if ( is_multisite() ) {
		switch_to_blog( $kestner_backup_heartbeat_site );
	}
	delete_option( 'kestner_backup_heartbeat_settings' );
	delete_option( 'kestner_backup_heartbeat_status' );
	if ( is_multisite() ) {
		restore_current_blog();
	}
}
delete_site_transient( 'kestner_backup_heartbeat_release' );
