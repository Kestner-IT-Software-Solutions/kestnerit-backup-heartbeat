<?php
/**
 * Updates from the releases of the public repository, started by hand.
 *
 * @package Kestner_Backup_Heartbeat
 */

namespace KestnerIT\BackupHeartbeat;

defined( 'ABSPATH' ) || exit;

/**
 * Read the description of a release. Only a package of this repository is accepted.
 *
 * @param string $body Content of update.json.
 * @return array<string,string> Empty when the content is not usable.
 */
function parse_release( $body ) {
	$data = json_decode( $body, true );
	if ( ! is_array( $data ) ) {
		return array();
	}

	$release = array();
	foreach ( array( 'version', 'package', 'requires', 'requires_php', 'tested' ) as $key ) {
		$release[ $key ] = isset( $data[ $key ] ) && is_string( $data[ $key ] ) ? $data[ $key ] : '';
	}

	// Version, tag and file name have to agree, or an old package could pose as a new release.
	$version = $release['version'];
	$package = 'https://github.com/' . REPOSITORY . '/releases/download/v' . $version . '/' . SLUG . '-' . $version . '.zip';
	if ( ! preg_match( '/^[0-9]+\.[0-9]+\.[0-9]+\z/', $version ) || $package !== $release['package'] ) {
		return array();
	}

	return $release;
}

/**
 * The newest release, cached so that update checks stay cheap.
 *
 * @return array<string,string> Empty when unknown.
 */
function latest_release() {
	$cached = get_site_transient( RELEASE_CACHE );
	if ( false !== $cached ) {
		return is_array( $cached ) ? $cached : array();
	}

	// A fixed user agent: the default one of WordPress names the website.
	$response = wp_remote_get(
		'https://github.com/' . REPOSITORY . '/releases/latest/download/update.json',
		array(
			'timeout'    => 5,
			'user-agent' => SLUG,
		)
	);
	$release  = array();
	if ( 200 === (int) wp_remote_retrieve_response_code( $response ) ) {
		$release = parse_release( wp_remote_retrieve_body( $response ) );
	}

	set_site_transient( RELEASE_CACHE, $release ? $release : 'none', $release ? 6 * HOUR_IN_SECONDS : HOUR_IN_SECONDS );

	return $release;
}

/**
 * Tell WordPress about the newest release of this plugin.
 *
 * @param mixed  $update      Value of earlier filters.
 * @param array  $plugin_data Headers of the plugin.
 * @param string $plugin_file Plugin being checked.
 * @return mixed
 */
function check_for_update( $update, $plugin_data, $plugin_file ) {
	if ( plugin_basename( PLUGIN_FILE ) !== $plugin_file ) {
		return $update;
	}

	$release = latest_release();
	if ( ! $release ) {
		return $update;
	}

	$home = 'https://github.com/' . REPOSITORY;

	return array_merge(
		$release,
		array(
			'id'   => $home,
			'slug' => SLUG,
			'url'  => $home,
		)
	);
}

/**
 * Answer "View details" here, or WordPress would ask wordpress.org about this slug.
 *
 * @param mixed  $result Value of earlier filters.
 * @param string $action Requested action.
 * @param object $args   Request.
 * @return mixed
 */
function plugin_information( $result, $action, $args ) {
	if ( 'plugin_information' !== $action || ! isset( $args->slug ) || SLUG !== $args->slug ) {
		return $result;
	}

	$release = latest_release();
	$home    = 'https://github.com/' . REPOSITORY;

	return (object) array(
		'name'     => 'Kestner.IT Backup Heartbeat',
		'slug'     => SLUG,
		'version'  => $release ? $release['version'] : get_file_data( PLUGIN_FILE, array( 'version' => 'Version' ) )['version'],
		'author'   => 'Kestner.IT',
		'homepage' => $home,
		// Not from wordpress.org, so no link to a page there.
		'external' => true,
		'sections' => array(
			'description' => sprintf(
				'<p>%1$s <a href="%2$s">%2$s</a></p>',
				esc_html__( 'Changes are listed with each release:', 'kestner-backup-heartbeat' ),
				esc_url( $home . '/releases' )
			),
		),
	);
}

/**
 * WordPress never updates this plugin automatically.
 *
 * @param mixed $update Value of earlier filters.
 * @param mixed $item   Update offer.
 * @return mixed
 */
function no_auto_update( $update, $item ) {
	if ( isset( $item->plugin ) && plugin_basename( PLUGIN_FILE ) === $item->plugin ) {
		return false;
	}

	return $update;
}

/**
 * Say so in the plugin list.
 *
 * @param string $html        Auto-update column.
 * @param string $plugin_file Plugin of the row.
 * @return string
 */
function auto_update_text( $html, $plugin_file ) {
	if ( plugin_basename( PLUGIN_FILE ) === $plugin_file ) {
		return esc_html__( 'Updates are started by hand', 'kestner-backup-heartbeat' );
	}

	return $html;
}
