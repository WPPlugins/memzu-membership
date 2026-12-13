<?php
/**
 * Housekeeping jobs.
 *
 * @package Memzu
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Cron.
 */
class Memzu_Cron {

	/**
	 * Hooks.
	 */
	public static function init() {
		add_action( 'memzu_daily', array( __CLASS__, 'cleanup' ) );
	}

	/**
	 * Cancels abandoned card/PayPal checkouts and trims the activity log.
	 */
	public static function cleanup() {
		global $wpdb;
		$pays    = memzu_table( 'payments' );
		$members = memzu_table( 'memberships' );
		$log     = memzu_table( 'activity' );
		$cut     = gmdate( 'Y-m-d H:i:s', time() - 2 * DAY_IN_SECONDS );

		// phpcs:disable WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching, WordPress.DB.PreparedSQL.InterpolatedNotPrepared -- Internal tables.
		$offline = Memzu_Payments::offline_gateways();
		$in      = Memzu_Memberships::placeholders( $offline );
		// phpcs:ignore WordPress.DB.PreparedSQLPlaceholders.ReplacementsWrongNumber, PluginCheck.Security.DirectDB.UnescapedDBParameter -- $in is a list of %s placeholders; every value goes through prepare().
		$stale = $wpdb->get_results( $wpdb->prepare( "SELECT id, membership_id FROM %i WHERE status = 'pending' AND gateway NOT IN ({$in}) AND created_at < %s LIMIT 500", array_merge( array( $pays ), $offline, array( $cut ) ) ), ARRAY_A );
		foreach ( (array) $stale as $row ) {
			$wpdb->update( $pays, array( 'status' => 'cancelled' ), array( 'id' => (int) $row['id'] ) );
			$wpdb->query( $wpdb->prepare( "UPDATE %i SET status = 'expired', updated_at = %s WHERE id = %d AND status = 'pending'", $members, memzu_now(), (int) $row['membership_id'] ) );
		}
		$wpdb->query( $wpdb->prepare( "DELETE FROM %i WHERE created_at < %s", $log, gmdate( 'Y-m-d H:i:s', time() - YEAR_IN_SECONDS ) ) );
		// phpcs:enable
	}
}
