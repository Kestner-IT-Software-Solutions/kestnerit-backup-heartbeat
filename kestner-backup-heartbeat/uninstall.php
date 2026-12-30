<?php
/**
 * Remove everything the plugin stored.
 *
 * @package Kestner_Backup_Heartbeat
 */

defined( 'WP_UNINSTALL_PLUGIN' ) || exit;

delete_option( 'kestner_backup_heartbeat_settings' );
delete_option( 'kestner_backup_heartbeat_status' );
delete_site_transient( 'kestner_backup_heartbeat_release' );
