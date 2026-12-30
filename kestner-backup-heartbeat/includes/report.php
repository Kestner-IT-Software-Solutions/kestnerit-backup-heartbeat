<?php
/**
 * What a backup run proves, and the push to the monitor.
 *
 * @package Kestner_Backup_Heartbeat
 */

namespace KestnerIT\BackupHeartbeat;

defined( 'ABSPATH' ) || exit;

/**
 * Which kinds of backup this run proves to be on remote storage.
 *
 * @param mixed $last_backup UpdraftPlus record of the run.
 * @param mixed $services    Remote storage of the job.
 * @param mixed $job_type    Job type of UpdraftPlus.
 * @param mixed $autobackup  Whether the job is an automatic pre-update backup.
 * @param mixed $upload_only Whether the job only uploads an existing backup set.
 * @return string[] Any of "db" and "files".
 */
function kinds( $last_backup, $services, $job_type, $autobackup, $upload_only ) {
	// Only a new, complete backup job. An increment can finish without any upload and
	// would hide a failing full backup.
	if ( ! is_array( $last_backup ) || empty( $last_backup['success'] ) || 'backup' !== $job_type || $autobackup || $upload_only ) {
		return array();
	}

	// "none" means local only, "remotesend" is a migration, and a mail is not a storage.
	$remote = array_diff( array_filter( (array) $services, 'is_string' ), array( '', 'none', 'remotesend', 'email' ) );
	if ( empty( $remote ) || empty( $last_backup['backup_array'] ) || ! is_array( $last_backup['backup_array'] ) ) {
		return array();
	}

	$parts = array_keys( $last_backup['backup_array'] );
	$kinds = array();

	if ( in_array( 'db', $parts, true ) ) {
		$kinds[] = 'db';
	}
	if ( array_intersect( $parts, array( 'plugins', 'themes', 'mu-plugins', 'uploads', 'others', 'wpcore', 'more' ) ) ) {
		$kinds[] = 'files';
	}

	return $kinds;
}

/**
 * Fingerprint of a website address. A hash, so that a search and replace over the
 * database of a copied website cannot move the settings to the copy.
 *
 * @param mixed $url Home URL.
 * @return string
 */
function site_fingerprint( $url ) {
	$address = (string) preg_replace( '#^https?://#i', '', (string) $url );

	return hash( 'sha256', strtolower( rtrim( $address, '/' ) ) );
}

/**
 * Fingerprint of this website. The stored option is used, because home_url() can
 * change with the language or the request.
 *
 * @return string
 */
function current_site() {
	return site_fingerprint( get_option( 'home' ) );
}

/**
 * The stored settings with every key present.
 *
 * @return array<string,string> Keys "db_url", "files_url", and "site".
 */
function settings() {
	$stored   = get_option( SETTINGS, array() );
	$stored   = is_array( $stored ) ? $stored : array();
	$settings = array();

	foreach ( array( 'db_url', 'files_url', 'site' ) as $key ) {
		$settings[ $key ] = isset( $stored[ $key ] ) && is_string( $stored[ $key ] ) ? $stored[ $key ] : '';
	}

	return $settings;
}

/**
 * Call one push URL.
 *
 * @param string $url Push URL.
 * @return int HTTP status, 0 without a connection.
 */
function push( $url ) {
	$response = wp_remote_get(
		$url,
		array(
			'timeout'     => 5,
			'redirection' => 0,
		)
	);

	// Status only: an error message could contain the URL.
	return is_wp_error( $response ) ? 0 : (int) wp_remote_retrieve_response_code( $response );
}

/**
 * Remember the last push of a kind for the settings page.
 *
 * @param string $kind "db" or "files".
 * @param int    $code HTTP status, 0 without a connection.
 */
function record( $kind, $code ) {
	$status = get_option( STATUS, array() );
	$status = is_array( $status ) ? $status : array();

	$status[ $kind ] = array(
		'time' => time(),
		'code' => $code,
	);
	update_option( STATUS, $status, false );
}

/**
 * Push one heartbeat per kind. Never changes the record and never fails a backup.
 *
 * @param mixed $last_backup UpdraftPlus record of the run.
 * @return mixed The record, unchanged.
 */
function report( $last_backup ) {
	global $updraftplus;

	try {
		if ( ! is_object( $updraftplus ) || ! is_callable( array( $updraftplus, 'jobdata_get' ) ) ) {
			return $last_backup;
		}

		$kinds = kinds(
			$last_backup,
			$updraftplus->jobdata_get( 'service' ),
			$updraftplus->jobdata_get( 'job_type' ),
			$updraftplus->jobdata_get( 'is_autobackup' ),
			$updraftplus->jobdata_get( 'local_upload' )
		);
		if ( ! $kinds ) {
			return $last_backup;
		}

		$settings = settings();
		if ( '' === $settings['db_url'] && '' === $settings['files_url'] ) {
			$updraftplus->log( 'Backup heartbeat: not sent, no push URL is configured' );
			return $last_backup;
		}

		// A copy of the website (staging, clone) must not keep the monitors up.
		if ( current_site() !== $settings['site'] ) {
			$updraftplus->log( 'Backup heartbeat: not sent, the settings belong to another website address' );
			return $last_backup;
		}

		foreach ( $kinds as $kind ) {
			$url = $settings[ $kind . '_url' ];
			if ( '' === $url ) {
				$updraftplus->log( "Backup heartbeat ($kind): no push URL is configured" );
				continue;
			}

			// Checked again here: a value can be written without passing the settings page.
			if ( 'https' !== wp_parse_url( $url, PHP_URL_SCHEME ) ) {
				$updraftplus->log( "Backup heartbeat ($kind): not sent, the stored URL is not https" );
				continue;
			}

			$code = push( $url );
			$updraftplus->log( "Backup heartbeat ($kind): " . ( $code ? "HTTP $code" : 'no connection' ) );
			record( $kind, $code );
		}
	} catch ( \Throwable $e ) {
		// phpcs:ignore WordPress.PHP.DevelopmentFunctions.error_log_error_log -- The only trace when the backup log is not available.
		error_log( 'Backup heartbeat failed: ' . get_class( $e ) );
	}

	return $last_backup;
}
