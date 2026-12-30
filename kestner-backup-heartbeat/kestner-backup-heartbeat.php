<?php
/**
 * Plugin Name:       Kestner.IT Backup Heartbeat
 * Plugin URI:        https://github.com/Kestner-IT-Software-Solutions/kestnerit-backup-heartbeat
 * Description:       Calls a monitoring push URL after a successful UpdraftPlus backup, separately for database and files.
 * Version:           2.0.0
 * Requires at least: 6.5
 * Requires PHP:      7.4
 * Requires Plugins:  updraftplus
 * Author:            Kestner.IT
 * License:           GPL-2.0-or-later
 * License URI:       https://www.gnu.org/licenses/gpl-2.0.html
 * Text Domain:       kestner-backup-heartbeat
 * Domain Path:       /languages
 * Update URI:        https://github.com/Kestner-IT-Software-Solutions/kestnerit-backup-heartbeat
 *
 * A missing push is the alarm, so every doubt in this plugin ends without a push.
 *
 * @package Kestner_Backup_Heartbeat
 */

namespace KestnerIT\BackupHeartbeat;

defined( 'ABSPATH' ) || exit;

const SLUG          = 'kestner-backup-heartbeat';
const REPOSITORY    = 'Kestner-IT-Software-Solutions/kestnerit-backup-heartbeat';
const SETTINGS      = 'kestner_backup_heartbeat_settings';
const STATUS        = 'kestner_backup_heartbeat_status';
const RELEASE_CACHE = 'kestner_backup_heartbeat_release';
const PLUGIN_FILE   = __FILE__;

require __DIR__ . '/includes/report.php';
require __DIR__ . '/includes/settings.php';
require __DIR__ . '/includes/updates.php';

/**
 * Load the translations shipped with the plugin.
 */
function load_translations() {
	load_plugin_textdomain( 'kestner-backup-heartbeat', false, dirname( plugin_basename( PLUGIN_FILE ) ) . '/languages' );
}

add_action( 'init', __NAMESPACE__ . '\\load_translations' );
add_filter( 'updraftplus_save_last_backup', __NAMESPACE__ . '\\report', 20 );
add_action( 'admin_init', __NAMESPACE__ . '\\register_settings' );
add_action( 'admin_menu', __NAMESPACE__ . '\\add_settings_page' );
add_filter( 'plugin_action_links_' . plugin_basename( PLUGIN_FILE ), __NAMESPACE__ . '\\action_links' );
add_action( 'update_option_' . SETTINGS, __NAMESPACE__ . '\\forget_status', 10, 2 );
add_filter( 'update_plugins_github.com', __NAMESPACE__ . '\\check_for_update', 10, 3 );
add_filter( 'plugins_api', __NAMESPACE__ . '\\plugin_information', 10, 3 );
add_filter( 'auto_update_plugin', __NAMESPACE__ . '\\no_auto_update', 100, 2 );
add_filter( 'plugin_auto_update_setting_html', __NAMESPACE__ . '\\auto_update_text', 10, 2 );
