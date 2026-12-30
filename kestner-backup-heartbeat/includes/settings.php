<?php
/**
 * The settings page. Stored push URLs are never printed.
 *
 * @package Kestner_Backup_Heartbeat
 */

namespace KestnerIT\BackupHeartbeat;

defined( 'ABSPATH' ) || exit;

/**
 * Register the option with the Settings API.
 */
function register_settings() {
	register_setting(
		SLUG,
		SETTINGS,
		array(
			'type'              => 'array',
			'sanitize_callback' => __NAMESPACE__ . '\\sanitize',
			'show_in_rest'      => false,
		)
	);
}

/**
 * Add the page below "Settings".
 */
function add_settings_page() {
	// UpdraftPlus backs up a network from its main site, so only that site has the settings.
	if ( ! is_main_site() ) {
		return;
	}

	add_options_page(
		__( 'Backup Heartbeat', 'kestner-backup-heartbeat' ),
		__( 'Backup Heartbeat', 'kestner-backup-heartbeat' ),
		'manage_options',
		SLUG,
		__NAMESPACE__ . '\\render_page'
	);
}

/**
 * Link to the page from the plugin list.
 *
 * @param string[] $links Action links.
 * @return string[]
 */
function action_links( $links ) {
	if ( ! is_main_site() ) {
		return $links;
	}

	$link = sprintf(
		'<a href="%1$s">%2$s</a>',
		esc_url( admin_url( 'options-general.php?page=' . SLUG ) ),
		esc_html__( 'Settings', 'kestner-backup-heartbeat' )
	);
	array_unshift( $links, $link );

	return $links;
}

/**
 * Name of a kind of backup.
 *
 * @param string $kind "db" or "files".
 * @return string
 */
function kind_label( $kind ) {
	return 'db' === $kind ? __( 'Database', 'kestner-backup-heartbeat' ) : __( 'Files', 'kestner-backup-heartbeat' );
}

/**
 * A usable push URL, or an empty string.
 *
 * @param string $value Entered value.
 * @return string
 */
function push_url( $value ) {
	$url   = esc_url_raw( $value, array( 'https' ) );
	$parts = wp_parse_url( $url );

	return is_array( $parts ) && isset( $parts['scheme'], $parts['host'] ) && 'https' === $parts['scheme'] ? $url : '';
}

/**
 * Tell the administrator about one kind while saving.
 *
 * @param string $kind "db" or "files".
 * @param string $text Message with "%s" for the kind.
 * @param string $type "error" or "warning".
 */
function saving_notice( $kind, $text, $type = 'error' ) {
	if ( function_exists( 'add_settings_error' ) ) {
		add_settings_error( SETTINGS, $kind . '_url', sprintf( $text, kind_label( $kind ) ), $type );
	}
}

/**
 * The last heartbeat of a URL says nothing about the URL that replaced it.
 *
 * @param mixed $before Settings before the save.
 * @param mixed $after  Settings after the save.
 */
function forget_status( $before, $after ) {
	$status = get_option( STATUS, array() );
	if ( ! is_array( $status ) || ! $status ) {
		return;
	}

	foreach ( array( 'db', 'files' ) as $kind ) {
		$key = $kind . '_url';
		if ( ( $before[ $key ] ?? '' ) !== ( $after[ $key ] ?? '' ) ) {
			unset( $status[ $kind ] );
		}
	}
	update_option( STATUS, $status, false );
}

/**
 * Turn the submitted form into the stored settings.
 *
 * An empty field keeps the stored URL. The website address is bound when a URL is
 * newly entered or when the administrator confirms it. WordPress can run this twice
 * for the first save, so the result must survive a second pass.
 *
 * @param mixed $input Submitted values.
 * @return array<string,string>
 */
function sanitize( $input ) {
	$input     = is_array( $input ) ? $input : array();
	$old       = settings();
	$new       = $old;
	$entered   = array();
	$retyped   = array();
	$confirmed = ! empty( $input['bind'] );
	$moved     = '' !== $old['site'] && current_site() !== $old['site'];

	foreach ( array( 'db', 'files' ) as $kind ) {
		$key = $kind . '_url';
		if ( ! empty( $input[ 'remove_' . $kind ] ) ) {
			$new[ $key ] = '';
			continue;
		}

		$value = isset( $input[ $key ] ) && is_string( $input[ $key ] ) ? trim( $input[ $key ] ) : '';
		if ( '' === $value ) {
			continue;
		}

		$url = push_url( $value );
		if ( '' === $url ) {
			/* translators: %s: "Database" or "Files". */
			saving_notice( $kind, __( '%s: only an https URL is accepted. This value was not saved.', 'kestner-backup-heartbeat' ) );
			continue;
		}

		if ( $url !== $old[ $key ] ) {
			$entered[] = $kind;
		} else {
			$retyped[] = $kind;
		}
		$new[ $key ] = $url;
	}

	// Typing only what is stored already does not move the settings to this address.
	if ( $moved && ! $confirmed && ! $entered ) {
		foreach ( $retyped as $kind ) {
			/* translators: %s: "Database" or "Files". */
			saving_notice( $kind, __( '%s: this URL is already stored. To use it for this address, the box below has to be ticked.', 'kestner-backup-heartbeat' ) );
		}
	}

	// The stored URLs belong to another address (copy or move): keep only what was just typed.
	if ( $entered && ! $confirmed && $moved ) {
		foreach ( array_diff( array( 'db', 'files' ), $entered, $retyped ) as $kind ) {
			if ( '' !== $new[ $kind . '_url' ] ) {
				/* translators: %s: "Database" or "Files". */
				saving_notice( $kind, __( '%s: the URL stored for the other website address was removed.', 'kestner-backup-heartbeat' ), 'warning' );
			}
			$new[ $kind . '_url' ] = '';
		}
	}

	if ( $entered || $confirmed ) {
		$new['site'] = current_site();
	}
	if ( '' === $new['db_url'] && '' === $new['files_url'] ) {
		$new['site'] = '';
	}

	return $new;
}

/**
 * Whether the stored URLs were saved for another website address.
 *
 * @param array<string,string> $settings Stored settings.
 * @return bool
 */
function belongs_elsewhere( $settings ) {
	return ( '' !== $settings['db_url'] || '' !== $settings['files_url'] ) && current_site() !== $settings['site'];
}

/**
 * What the administrator has to know.
 *
 * @param array<string,string> $settings Stored settings.
 * @param array<string,mixed>  $status   Last pushes.
 * @return array<int,string[]> Pairs of notice type and text.
 */
function notices( $settings, $status ) {
	$notices = array();

	if ( ! defined( 'UPDRAFTPLUS_DIR' ) ) {
		$notices[] = array( 'error', __( 'UpdraftPlus is not active. Nothing can be reported.', 'kestner-backup-heartbeat' ) );
	}
	if ( function_exists( 'kestner_backup_heartbeat_report' ) ) {
		$notices[] = array( 'error', __( 'The earlier must-use version is still installed. Delete wp-content/mu-plugins/kestner-backup-heartbeat.php and its lines in wp-config.php.', 'kestner-backup-heartbeat' ) );
	}
	if ( belongs_elsewhere( $settings ) ) {
		$notices[] = array( 'error', __( 'The push URLs were saved for another website address (copy or move). Nothing is sent until this is confirmed below.', 'kestner-backup-heartbeat' ) );
	}

	foreach ( array( 'db', 'files' ) as $kind ) {
		if ( '' === $settings[ $kind . '_url' ] ) {
			$notices[] = array(
				'warning',
				/* translators: %s: "Database" or "Files". */
				sprintf( __( '%s: no push URL is stored, so these backups are not reported.', 'kestner-backup-heartbeat' ), kind_label( $kind ) ),
			);
			continue;
		}

		$code = isset( $status[ $kind ]['code'] ) ? (int) $status[ $kind ]['code'] : null;
		if ( null !== $code && ( $code < 200 || $code > 299 ) ) {
			$notices[] = array(
				'warning',
				/* translators: %s: "Database" or "Files". */
				sprintf( __( '%s: the monitoring did not accept the last heartbeat.', 'kestner-backup-heartbeat' ), kind_label( $kind ) ),
			);
		}
	}

	return $notices;
}

/**
 * One row of the form. The value of the field is always empty.
 *
 * @param string $kind   "db" or "files".
 * @param bool   $stored Whether a URL is stored.
 */
function render_field( $kind, $stored ) {
	$id          = SLUG . '-' . $kind;
	$placeholder = $stored ? __( 'Stored. Leave empty to keep it.', 'kestner-backup-heartbeat' ) : 'https://';
	?>
	<tr>
		<th scope="row">
			<label for="<?php echo esc_attr( $id ); ?>">
				<?php
				/* translators: %s: "Database" or "Files". */
				echo esc_html( sprintf( __( 'Push URL: %s', 'kestner-backup-heartbeat' ), kind_label( $kind ) ) );
				?>
			</label>
		</th>
		<td>
			<input type="url" class="regular-text" id="<?php echo esc_attr( $id ); ?>" name="<?php echo esc_attr( SETTINGS . '[' . $kind . '_url]' ); ?>" value="" placeholder="<?php echo esc_attr( $placeholder ); ?>" autocomplete="off" spellcheck="false">
			<?php if ( $stored ) : ?>
				<p>
					<label>
						<input type="checkbox" name="<?php echo esc_attr( SETTINGS . '[remove_' . $kind . ']' ); ?>" value="1">
						<?php esc_html_e( 'Remove the stored URL', 'kestner-backup-heartbeat' ); ?>
					</label>
				</p>
			<?php endif; ?>
		</td>
	</tr>
	<?php
}

/**
 * The settings page.
 */
function render_page() {
	if ( ! current_user_can( 'manage_options' ) ) {
		return;
	}

	$settings = settings();
	$status   = get_option( STATUS, array() );
	$status   = is_array( $status ) ? $status : array();
	?>
	<div class="wrap">
		<h1><?php echo esc_html( get_admin_page_title() ); ?></h1>

		<?php foreach ( notices( $settings, $status ) as $notice ) : ?>
			<div class="notice notice-<?php echo esc_attr( $notice[0] ); ?> inline"><p><?php echo esc_html( $notice[1] ); ?></p></div>
		<?php endforeach; ?>

		<p><?php esc_html_e( 'After each successful UpdraftPlus backup to a remote storage, this website calls a push URL of your monitoring. When the call stays away, the monitoring raises the alarm. Incremental runs, backups before updates, and local backups are not reported.', 'kestner-backup-heartbeat' ); ?></p>

		<form action="options.php" method="post">
			<?php settings_fields( SLUG ); ?>
			<table class="form-table" role="presentation">
				<?php
				foreach ( array( 'db', 'files' ) as $kind ) {
					render_field( $kind, '' !== $settings[ $kind . '_url' ] );
				}
				?>
				<?php if ( belongs_elsewhere( $settings ) ) : ?>
					<tr>
						<th scope="row"><?php esc_html_e( 'Website address', 'kestner-backup-heartbeat' ); ?></th>
						<td>
							<label>
								<input type="checkbox" name="<?php echo esc_attr( SETTINGS . '[bind]' ); ?>" value="1">
								<?php esc_html_e( 'This website is the one that should report with the stored URLs.', 'kestner-backup-heartbeat' ); ?>
							</label>
						</td>
					</tr>
				<?php endif; ?>
			</table>
			<?php submit_button(); ?>
		</form>

		<h2><?php esc_html_e( 'Last heartbeat', 'kestner-backup-heartbeat' ); ?></h2>
		<table class="widefat striped" style="max-width: 40em;">
			<thead>
				<tr>
					<th scope="col"><?php esc_html_e( 'Backup', 'kestner-backup-heartbeat' ); ?></th>
					<th scope="col"><?php esc_html_e( 'Time', 'kestner-backup-heartbeat' ); ?></th>
					<th scope="col"><?php esc_html_e( 'Answer', 'kestner-backup-heartbeat' ); ?></th>
				</tr>
			</thead>
			<tbody>
				<?php foreach ( array( 'db', 'files' ) as $kind ) : ?>
					<tr>
						<td><?php echo esc_html( kind_label( $kind ) ); ?></td>
						<?php if ( isset( $status[ $kind ]['time'], $status[ $kind ]['code'] ) ) : ?>
							<td><?php echo esc_html( wp_date( get_option( 'date_format' ) . ' ' . get_option( 'time_format' ), (int) $status[ $kind ]['time'] ) ); ?></td>
							<td><?php echo esc_html( $status[ $kind ]['code'] ? 'HTTP ' . (int) $status[ $kind ]['code'] : __( 'No connection', 'kestner-backup-heartbeat' ) ); ?></td>
						<?php else : ?>
							<td><?php esc_html_e( 'Never', 'kestner-backup-heartbeat' ); ?></td>
							<td>&ndash;</td>
						<?php endif; ?>
					</tr>
				<?php endforeach; ?>
			</tbody>
		</table>
	</div>
	<?php
}
