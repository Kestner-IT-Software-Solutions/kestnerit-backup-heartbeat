<?php
/**
 * What the last real backup run did: wp eval-file real-result.php <push|silent>
 */

global $updraftplus;

list( $expected ) = $args;

$logs = (array) glob( $updraftplus->backups_dir_location() . '/log.*.txt' );
usort(
	$logs,
	function ( $a, $b ) {
		return filemtime( $a ) <=> filemtime( $b );
	}
);
$log    = $logs ? (string) file_get_contents( end( $logs ) ) : '';
$pushes = array_values( array_unique( (array) get_option( 'kbh_test_pushes', array() ) ) );

WP_CLI::log( 'UpdraftPlus ' . $updraftplus->version . ', logs: ' . count( $logs ) . ', pushes: ' . count( $pushes ) );
foreach ( preg_grep( '/heartbeat|ftp|succeeded|error|fail/i', explode( "\n", $log ) ) as $line ) {
	WP_CLI::log( '  ' . substr( $line, 0, 200 ) );
}

if ( 'push' === $expected ) {
	$ok = array( 'https://monitor.example.com/api/push/db' ) === $pushes && false !== strpos( $log, 'Backup heartbeat (db): HTTP 200' );
} else {
	// The run must have tried to upload and failed; a run that never got there proves nothing.
	$ok = array() === $pushes && preg_match( '/login|upload|ftp/i', $log ) && false === strpos( $log, 'Backup heartbeat' );
}
if ( ! $ok ) {
	WP_CLI::error( "expected $expected" );
}
WP_CLI::success( "real backup: $expected" );
