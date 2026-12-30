<?php
/**
 * Run the retries UpdraftPlus scheduled, as cron would in a later request.
 */

define( 'UPDRAFTPLUS_FOLLOWUPS_ALLOWED', true );

$events = array();
foreach ( (array) _get_cron_array() as $time => $hooks ) {
	foreach ( $hooks['updraft_backup_resume'] ?? array() as $event ) {
		$events[] = array( $time, $event['args'] );
	}
}
if ( ! $events ) {
	WP_CLI::error( 'no retry is scheduled' );
}
WP_CLI::log( 'retries to run: ' . count( $events ) );
foreach ( $events as $event ) {
	wp_unschedule_event( $event[0], 'updraft_backup_resume', $event[1] );
	do_action_ref_array( 'updraft_backup_resume', $event[1] );
}
