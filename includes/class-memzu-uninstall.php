<?php
/**
 * Data cleanup after the plugin is deleted, only when the admin chose to.
 *
 * Runs on the Freemius "after_uninstall" action instead of uninstall.php, so
 * Freemius can still report the uninstall and the owner's feedback.
 *
 * @package Memzu
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Uninstall.
 */
class Memzu_Uninstall {

	/**
	 * Remove plugin data (only when the owner opted in).
	 */
	public static function cleanup() {
		$memzu_settings = get_option( 'memzu_settings', array() );
		if ( empty( $memzu_settings['advanced']['delete_data'] ) ) {
			return;
		}

		global $wpdb;

		// Every table Memzu created, including any an add-on created with the same prefix.
		$memzu_tables = $wpdb->get_col( $wpdb->prepare( 'SHOW TABLES LIKE %s', $wpdb->esc_like( $wpdb->prefix . 'memzu_' ) . '%' ) ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching -- Uninstall cleanup.
		foreach ( (array) $memzu_tables as $memzu_table ) {
			$wpdb->query( $wpdb->prepare( 'DROP TABLE IF EXISTS %i', $memzu_table ) ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching, WordPress.DB.DirectDatabaseQuery.SchemaChange -- Uninstall cleanup of our own tables.
		}

		$memzu_forms = get_posts(
			array(
				'post_type'      => 'memzu_form',
				'post_status'    => 'any',
				'posts_per_page' => -1,
				'fields'         => 'ids',
			)
		);
		foreach ( $memzu_forms as $memzu_form ) {
			wp_delete_post( $memzu_form, true );
		}

		foreach ( array( 'memzu_settings', 'memzu_rules', 'memzu_db_version', 'memzu_default_forms', 'memzu_seeded_plans', 'memzu_form_customized', 'memzu_flush_rewrites' ) as $memzu_option ) {
			delete_option( $memzu_option );
		}

		$wpdb->query( "DELETE FROM {$wpdb->usermeta} WHERE meta_key LIKE 'memzu\_%'" ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching -- Uninstall cleanup.
		$wpdb->query( "DELETE FROM {$wpdb->postmeta} WHERE meta_key IN ('_memzu_access','_memzu_menu','_memzu_upload')" ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching -- Uninstall cleanup.

		$memzu_admin = get_role( 'administrator' );
		if ( $memzu_admin ) {
			$memzu_admin->remove_cap( 'memzu_manage' );
		}

		wp_clear_scheduled_hook( 'memzu_hourly' );
		wp_clear_scheduled_hook( 'memzu_daily' );
	}
}
