<?php
/**
 * A real UpdraftPlus backup to an FTP server: wp eval-file real-backup.php <host:port> <password>
 * The result is checked by real-result.php in its own process, so that a run which ends
 * the script early cannot look like a success.
 */

list( $host, $password ) = $args;

global $updraftplus;

require_once ABSPATH . 'wp-admin/includes/admin.php';

update_option( 'updraft_service', array( 'ftp' ) );
update_option(
	'updraft_ftp',
	array(
		'version'  => 1,
		'settings' => array(
			's-ci' => array(
				'host'             => $host,
				'user'             => 'ci',
				'pass'             => $password,
				'path'             => '',
				'passive'          => 1,
				'instance_enabled' => 1,
			),
		),
	)
);

call_user_func( 'KestnerIT\\BackupHeartbeat\\register_settings' );
update_option(
	'kestner_backup_heartbeat_settings',
	array(
		'db_url'    => 'https://monitor.example.com/api/push/db',
		'files_url' => 'https://monitor.example.com/api/push/files',
		'bind'      => '1',
	)
);
delete_option( 'kbh_test_pushes' );

// Let UpdraftPlus schedule retries outside of cron, so that a failed upload is tried again.
define( 'UPDRAFTPLUS_FOLLOWUPS_ALLOWED', true );

// Integers, as for "Backup Now": booleans would mean a scheduled run.
$updraftplus->boot_backup( 0, 1 );

$dir = $updraftplus->backups_dir_location();

// Give a failed upload its retries: run the resumptions UpdraftPlus scheduled.
for ( $i = 0; $i < 4; $i++ ) {
	$events = array();
	foreach ( (array) _get_cron_array() as $time => $hooks ) {
		if ( isset( $hooks['updraft_backup_resume'] ) ) {
			foreach ( $hooks['updraft_backup_resume'] as $event ) {
				$events[] = array( $time, $event['args'] );
			}
		}
	}
	foreach ( $events as $event ) {
		wp_unschedule_event( $event[0], 'updraft_backup_resume', $event[1] );
		do_action_ref_array( 'updraft_backup_resume', $event[1] );
	}
}

WP_CLI::log( 'backup run returned' );
