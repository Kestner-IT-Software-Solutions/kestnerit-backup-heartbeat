<?php
/**
 * What the last real backup run did: wp eval-file real-result.php <push|silent> <db|files>
 */

global $updraftplus;

list( $expected, $kind ) = $args;

$logs = (array) glob( $updraftplus->backups_dir_location() . '/log.*.txt' );
usort(
	$logs,
	function ( $a, $b ) {
		return filemtime( $a ) <=> filemtime( $b );
	}
);
$log    = $logs ? (string) file_get_contents( end( $logs ) ) : '';
$pushes = array_values( (array) get_option( 'kbh_test_pushes', array() ) );

WP_CLI::log( 'UpdraftPlus ' . $updraftplus->version . ', logs: ' . count( $logs ) . ', pushes: ' . count( $pushes ) );
foreach ( preg_grep( '/heartbeat|log in|upload|succeeded|error|terminat/i', explode( "\n", $log ) ) as $line ) {
	WP_CLI::log( '  ' . substr( $line, 0, 200 ) );
}

if ( 'push' === $expected ) {
	$ok = array( "https://monitor.example.com/api/push/$kind" ) === $pushes && 1 === substr_count( $log, "Backup heartbeat ($kind): HTTP 200" );
} else {
	// The first attempt and a retry must both have failed at the login, without any heartbeat.
	$ok = array() === $pushes && substr_count( $log, 'did not successfully log in' ) >= 2 && false === strpos( $log, 'Backup heartbeat' );
}
if ( ! $ok ) {
	WP_CLI::error( "expected $expected for $kind" );
}
WP_CLI::success( "real backup: $expected for $kind" );
