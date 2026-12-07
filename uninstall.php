<?php
/**
 * Удаление плагина: опции, очередь, кеш размеров; папка обложек — по галочке в настройках.
 *
 * @package NB_Video_Embed
 */

if ( ! defined( 'WP_UNINSTALL_PLUGIN' ) ) {
	exit;
}

global $wpdb;

$nbve_opt    = get_option( 'nbve_settings' );
$nbve_delete = is_array( $nbve_opt ) && ! empty( $nbve_opt['delete_covers'] );

delete_option( 'nbve_settings' );
delete_option( 'nbve_queue' );
delete_option( 'nbve_failed' );
delete_transient( 'nbve_flush_hint' );
wp_clear_scheduled_hook( 'nbve_cron' );
wp_clear_scheduled_hook( 'nbve_cron_more' );

// Кеш размеров обложек.
$wpdb->query( // phpcs:ignore WordPress.DB.DirectDatabaseQuery
	$wpdb->prepare(
		"DELETE FROM {$wpdb->options} WHERE option_name LIKE %s OR option_name LIKE %s",
		$wpdb->esc_like( '_transient_nbve_d_' ) . '%',
		$wpdb->esc_like( '_transient_timeout_nbve_d_' ) . '%'
	)
);

if ( $nbve_delete ) {
	$nbve_u   = wp_upload_dir( null, false );
	$nbve_dir = trailingslashit( $nbve_u['basedir'] ) . 'nbve/';
	if ( is_dir( $nbve_dir ) ) {
		$nbve_files = glob( $nbve_dir . '*' );
		if ( is_array( $nbve_files ) ) {
			foreach ( $nbve_files as $nbve_f ) {
				if ( is_file( $nbve_f ) ) {
					@unlink( $nbve_f ); // phpcs:ignore WordPress.PHP.NoSilencedErrors
				}
			}
		}
		@rmdir( $nbve_dir ); // phpcs:ignore WordPress.PHP.NoSilencedErrors
	}
}
