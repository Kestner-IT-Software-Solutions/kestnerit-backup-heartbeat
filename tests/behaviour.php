<?php
/**
 * Behaviour of the plugin inside a real WordPress: wp eval-file behaviour.php
 * No request leaves the test.
 */

$ns                  = 'KestnerIT\\BackupHeartbeat\\';
$GLOBALS['kbh_fail'] = 0;
$check               = function ( $name, $ok ) {
	WP_CLI::log( ( $ok ? 'ok   ' : 'FAIL ' ) . $name );
	if ( ! $ok ) {
		++$GLOBALS['kbh_fail'];
	}
};

require_once ABSPATH . 'wp-admin/includes/admin.php';

$check( 'plugin is loaded', function_exists( $ns . 'report' ) );
$check( 'UpdraftPlus is active', defined( 'UPDRAFTPLUS_DIR' ) );
$check( 'hook is registered', false !== has_filter( 'updraftplus_save_last_backup', $ns . 'report' ) );

$GLOBALS['kbh_requests'] = array();
$GLOBALS['kbh_code']     = 200;
$GLOBALS['kbh_body']     = '';
add_filter(
	'pre_http_request',
	function ( $pre, $args, $url ) {
		$GLOBALS['kbh_requests'][] = $url;
		return array(
			'response' => array(
				'code'    => $GLOBALS['kbh_code'],
				'message' => '',
			),
			'body'     => $GLOBALS['kbh_body'],
			'headers'  => array(),
			'cookies'  => array(),
		);
	},
	10,
	3
);

$fake = new class() {
	public $job   = array();
	public $lines = array();
	public function jobdata_get( $key ) {
		return isset( $this->job[ $key ] ) ? $this->job[ $key ] : null;
	}
	public function log( $line ) {
		$this->lines[] = $line;
	}
};

$real                   = isset( $GLOBALS['updraftplus'] ) ? $GLOBALS['updraftplus'] : null;
$GLOBALS['updraftplus'] = $fake;
$all_lines              = array();

$run = function ( $parts, $job = array(), $success = 1 ) use ( $fake, $ns, &$all_lines ) {
	$GLOBALS['kbh_requests'] = array();
	$fake->lines             = array();
	$fake->job               = array_merge(
		array(
			'service'  => array( 'ftp' ),
			'job_type' => 'backup',
		),
		$job
	);
	$record = array(
		'success'      => $success,
		'backup_array' => array_fill_keys( $parts, 'file' ),
	);
	$result = call_user_func( $ns . 'report', $record );
	$all_lines = array_merge( $all_lines, $fake->lines );
	return $result === $record ? $GLOBALS['kbh_requests'] : array( 'record changed' );
};

$option = 'kestner_backup_heartbeat_settings';
$db     = 'https://monitor.example.com/api/push/db-secret?status=up&msg=OK&ping=';
$files  = 'https://monitor.example.com/api/push/files-secret?status=up&msg=OK&ping=';
$save   = function ( $input ) use ( $option ) {
	update_option( $option, $input );
	return get_option( $option );
};

delete_option( $option );
delete_option( 'kestner_backup_heartbeat_status' );
call_user_func( $ns . 'register_settings' );

$check( 'nothing is sent without configuration', array() === $run( array( 'db' ) ) );

$stored = $save( array( 'db_url' => $db, 'files_url' => '' ) );
$check( 'first save keeps the URL including its query', $db === $stored['db_url'] );
$check( 'first save binds the website address', '' !== $stored['site'] );
$check( 'database run pushes the database URL only', array( $db ) === $run( array( 'db' ) ) );
$check( 'files run without files URL sends nothing', array() === $run( array( 'plugins', 'uploads' ) ) );

$stored = $save( array( 'db_url' => '', 'files_url' => $files ) );
$check( 'an empty field keeps the stored URL', $db === $stored['db_url'] && $files === $stored['files_url'] );
$stored = $save( array( 'db_url' => 'http://monitor.example.com/x' ) );
$check( 'an http URL is refused', $db === $stored['db_url'] );
$stored = $save( array( 'db_url' => 'javascript:alert(1)' ) );
$check( 'a script URL is refused', $db === $stored['db_url'] );

$check( 'full run pushes both', array( $db, $files ) === $run( array( 'db', 'plugins' ) ) );
$check( 'failed run sends nothing', array() === $run( array( 'db' ), array(), 0 ) );
$check( 'incremental run sends nothing', array() === $run( array( 'uploads' ), array( 'job_type' => 'incremental' ) ) );
$check( 'backup before update sends nothing', array() === $run( array( 'db' ), array( 'is_autobackup' => true ) ) );
$check( 'upload of an existing set sends nothing', array() === $run( array( 'db' ), array( 'local_upload' => true ) ) );
foreach ( array( 'none', '', 'email', 'remotesend' ) as $service ) {
	$check( "no remote storage ($service) sends nothing", array() === $run( array( 'db' ), array( 'service' => array( $service ) ) ) );
}

$GLOBALS['kbh_code'] = 404;
$run( array( 'db' ) );
$status = get_option( 'kestner_backup_heartbeat_status' );
$check( 'the answer of the monitoring is recorded', 404 === $status['db']['code'] );
$notices = call_user_func( $ns . 'notices', call_user_func( $ns . 'settings' ), $status );
$check( 'a refused heartbeat is shown', false !== strpos( wp_json_encode( $notices ), 'did not accept' ) );
$GLOBALS['kbh_code'] = 200;

$save( array( 'db_url' => $db . 'new' ) );
$status = get_option( 'kestner_backup_heartbeat_status' );
$check( 'a replaced URL loses the old answer', ! isset( $status['db'] ) );
$save( array( 'db_url' => $db ) );

// Errors of the push must not carry the URL into a log.
$broken = function ( $pre, $args, $url ) {
	return new WP_Error( 'http_request_failed', "cannot reach $url" );
};
add_filter( 'pre_http_request', $broken, 20, 3 );
$run( array( 'db' ) );
$check( 'a connection error is logged without the URL', array( 'Backup heartbeat (db): no connection' ) === $fake->lines );
remove_filter( 'pre_http_request', $broken, 20 );
$throws = function ( $pre, $args, $url ) {
	throw new RuntimeException( "cannot reach $url" );
};
add_filter( 'pre_http_request', $throws, 20, 3 );
$run( array( 'db' ) );
$check( 'an exception does not reach UpdraftPlus', array() === $fake->lines );
remove_filter( 'pre_http_request', $throws, 20 );

// Written past the settings page, as a tool could do it.
$sanitizers = 'sanitize_option_' . $option;
remove_filter( $sanitizers, $ns . 'sanitize' );
update_option( $option, array_merge( get_option( $option ), array( 'db_url' => 'http://monitor.example.com/api/push/db-secret' ) ) );
$check( 'a stored http URL is not called', array() === $run( array( 'db' ) ) );
add_filter( $sanitizers, $ns . 'sanitize' );
$save( array( 'db_url' => $db ) );

// Through a filter: the address can be fixed by a constant, as it is in wp-env.
$copy = function () {
	return 'https://staging.example.com';
};
add_filter( 'option_home', $copy, 100 );
$check( 'a copy with another address sends nothing', array() === $run( array( 'db', 'plugins' ) ) );
$notices = call_user_func( $ns . 'notices', call_user_func( $ns . 'settings' ), array() );
$check( 'the copy is named on the page', false !== strpos( wp_json_encode( $notices ), 'another website address' ) );
$stored = $save( array( 'db_url' => '', 'files_url' => '' ) );
$check( 'saving nothing on a copy does not bind it', array() === $run( array( 'db' ) ) );
$save( array( 'db_url' => $db ) );
$check( 'entering the stored URL again does not bind a copy', array() === $run( array( 'db' ) ) );
$check( 'and the page says why', false !== strpos( wp_json_encode( get_settings_errors( $option ) ), 'already stored' ) );
$other  = 'https://monitor.example.com/api/push/copy-secret';
$stored = $save( array( 'db_url' => $other ) );
$check( 'a new URL on a copy drops the other stored URL', $other === $stored['db_url'] && '' === $stored['files_url'] );
$check( 'and the page says so', false !== strpos( wp_json_encode( get_settings_errors( $option ) ), 'was removed' ) );
remove_filter( 'option_home', $copy, 100 );
// Back on the first address the settings now belong to the copy, so this is a move again.
$stored = $save(
	array(
		'db_url'    => $other,
		'files_url' => $files,
	)
);
$check( 'a re-typed URL is kept next to a new one', $other === $stored['db_url'] && $files === $stored['files_url'] );
add_filter( 'option_home', $copy, 100 );
$stored = $save(
	array(
		'remove_files' => '1',
		'bind'         => '1',
	)
);
remove_filter( 'option_home', $copy, 100 );
$check( 'the original address no longer matches', array() === $run( array( 'db' ) ) );
$stored = $save( array( 'bind' => '1' ) );
$check( 'confirming binds the current address', array( $other ) === $run( array( 'db' ) ) );

$stored = $save( array( 'db_url' => $db, 'files_url' => $files ) );

$lines = implode( "\n", $all_lines );
$check( 'no log line contains a URL', false === strpos( $lines, 'secret' ) && false === strpos( $lines, '://' ) );

wp_set_current_user( 1 );
ob_start();
call_user_func( $ns . 'render_page' );
$html = ob_get_clean();
$check( 'the settings page renders the form', false !== strpos( $html, 'name="' . $option . '[db_url]"' ) );
$check( 'the settings page never prints a stored URL', false === strpos( $html, 'secret' ) && false === strpos( $html, 'monitor.example.com' ) );
$check( 'the settings page says that a URL is stored', false !== strpos( $html, 'Stored. Leave empty to keep it.' ) );
wp_set_current_user( 0 );
ob_start();
call_user_func( $ns . 'render_page' );
$check( 'without the capability nothing is rendered', '' === ob_get_clean() );

$stored = $save( array( 'remove_db' => '1' ) );
$check( 'a URL can be removed', '' === $stored['db_url'] && $files === $stored['files_url'] );

$plugin  = 'kestner-backup-heartbeat/kestner-backup-heartbeat.php';
$release = array(
	'version'      => '9.9.9',
	'package'      => 'https://github.com/Kestner-IT-Software-Solutions/kestnerit-backup-heartbeat/releases/download/v9.9.9/kestner-backup-heartbeat-9.9.9.zip',
	'requires'     => '6.5',
	'requires_php' => '7.4',
	'tested'       => '7.2',
);
$offer   = function ( $data, $file ) {
	delete_site_transient( 'kestner_backup_heartbeat_release' );
	$GLOBALS['kbh_body'] = wp_json_encode( $data );
	return apply_filters( 'update_plugins_github.com', false, array(), $file );
};
$result  = $offer( $release, $plugin );
$check( 'a newer release is offered', is_array( $result ) && '9.9.9' === $result['version'] && $release['package'] === $result['package'] );
$check( 'other plugins are left alone', false === $offer( $release, 'other/other.php' ) );
$check( 'a package from elsewhere is refused', false === $offer( array_merge( $release, array( 'package' => 'https://example.com/x.zip' ) ), $plugin ) );
$check( 'a package path that leaves the repository is refused', false === $offer( array_merge( $release, array( 'package' => 'https://github.com/Kestner-IT-Software-Solutions/kestnerit-backup-heartbeat/releases/download/../../x.zip' ) ), $plugin ) );
$elsewhere = str_replace( 'Kestner-IT-Software-Solutions', 'someone-else', $release['package'] );
$check( 'a package of another repository is refused', false === $offer( array_merge( $release, array( 'package' => $elsewhere ) ), $plugin ) );
$check( 'a version that does not match its package is refused', false === $offer( array_merge( $release, array( 'version' => '10.0.0' ) ), $plugin ) );
$offer( $release, $plugin );
$info = apply_filters( 'plugins_api', false, 'plugin_information', (object) array( 'slug' => 'kestner-backup-heartbeat' ) );
$check( 'the details of the plugin are answered here', is_object( $info ) && '9.9.9' === $info->version );
delete_site_transient( 'kestner_backup_heartbeat_release' );
$check( 'automatic update is off', false === apply_filters( 'auto_update_plugin', true, (object) array( 'plugin' => $plugin ) ) );

load_textdomain( 'kestner-backup-heartbeat', WP_PLUGIN_DIR . '/kestner-backup-heartbeat/languages/kestner-backup-heartbeat-de_DE.mo' );
$check( 'the German translation is shipped', 'Datenbank' === call_user_func( $ns . 'kind_label', 'db' ) );

$GLOBALS['updraftplus'] = $real;

if ( $GLOBALS['kbh_fail'] ) {
	WP_CLI::error( $GLOBALS['kbh_fail'] . ' check(s) failed' );
}
WP_CLI::success( 'behaviour' );
