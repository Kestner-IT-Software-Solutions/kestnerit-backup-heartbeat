<?php
/**
 * A real UpdraftPlus backup to an FTP server: wp eval-file real-backup.php <host:port> <password> <expected>
 * "expected" is "push" or "silent". Proves the hook against the installed UpdraftPlus.
 */

list( $host, $password, $expected ) = $args;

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

UpdraftPlus_Options::update_updraft_option( 'updraft_debug_mode', 1 );
$started = $updraftplus->boot_backup( false, true );

$dir = $updraftplus->backups_dir_location();
WP_CLI::log( 'start returned ' . wp_json_encode( $started ) . ', backup folder writable: ' . ( wp_is_writable( $dir ) ? 'yes' : 'no' ) . ', logs: ' . count( (array) glob( $dir . '/log.*.txt' ) ) );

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

$pushes = (array) get_option( 'kbh_test_pushes', array() );
$pushes = array_values( array_unique( $pushes ) );
WP_CLI::log( 'UpdraftPlus ' . $updraftplus->version . ', pushes: ' . count( $pushes ) );

$wanted = 'push' === $expected ? array( 'https://monitor.example.com/api/push/db' ) : array();
if ( $wanted !== $pushes ) {
	// Test credentials only, so the log of the run can be shown.
	$logs = glob( $dir . '/log.*.txt' );
	foreach ( array_slice( (array) $logs, -1 ) as $log ) {
		WP_CLI::log( implode( '', array_slice( file( $log ), -60 ) ) );
	}
	WP_CLI::log( 'DIAG logfile=' . wp_json_encode( basename( (string) $updraftplus->logfile_name ) ) . ' exists=' . ( is_file( (string) $updraftplus->logfile_name ) ? 'yes' : 'no' ) );
	WP_CLI::log( 'DIAG errors=' . wp_json_encode( $updraftplus->errors ) );
	WP_CLI::log( 'DIAG files=' . wp_json_encode( array_map( 'basename', (array) glob( $dir . '/*' ) ) ) );
	WP_CLI::log( 'DIAG cron=' . wp_json_encode( array_map( 'array_keys', (array) _get_cron_array() ) ) );
	WP_CLI::log( 'DIAG job=' . wp_json_encode( $updraftplus->jobdata_getarray( $updraftplus->nonce ) ) );
	WP_CLI::error( "expected $expected" );
}
WP_CLI::success( "real backup: $expected" );
