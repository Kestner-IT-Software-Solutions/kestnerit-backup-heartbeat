<?php
/**
 * Test helper, loaded as must-use plugin in CI only: note monitoring pushes instead of sending them.
 */

add_filter(
	'pre_http_request',
	function ( $pre, $args, $url ) {
		if ( 0 !== strpos( $url, 'https://monitor.example.com/' ) ) {
			return $pre;
		}
		$pushes   = (array) get_option( 'kbh_test_pushes', array() );
		$pushes[] = $url;
		update_option( 'kbh_test_pushes', $pushes, false );

		return array(
			'response' => array(
				'code'    => 200,
				'message' => 'OK',
			),
			'body'     => '',
			'headers'  => array(),
			'cookies'  => array(),
		);
	},
	10,
	3
);
