<?php
/**
 * A real UpdraftPlus backup to an FTP server: wp eval-file real-backup.php <host:port> <password> <db|files>
 * The result is checked by real-result.php in its own process, so that a run which ends
 * the script early cannot look like a success.
 */

list( $host, $password, $kind ) = $args;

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
$updraftplus->boot_backup( 'files' === $kind ? 1 : 0, 'db' === $kind ? 1 : 0 );
WP_CLI::log( 'backup run returned' );
