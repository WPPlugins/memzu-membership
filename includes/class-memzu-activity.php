<?php
/**
 * Activity log (member timeline and the admin feed).
 *
 * @package Memzu
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Activity log.
 */
class Memzu_Activity {

	/**
	 * Records an event.
	 *
	 * @param string $type    Event type (e.g. user.registered).
	 * @param int    $user_id Member it concerns.
	 * @param string $message Human readable message.
	 * @param array  $meta    Extra data.
	 * @return int Row id.
	 */
	public static function log( $type, $user_id, $message, $meta = array() ) {
		global $wpdb;
		// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery -- Custom table insert.
		$wpdb->insert(
			memzu_table( 'activity' ),
			array(
				'user_id'    => absint( $user_id ),
				'actor_id'   => get_current_user_id(),
				'type'       => sanitize_key( str_replace( '.', '_', $type ) ),
				'message'    => wp_strip_all_tags( $message ),
				'meta'       => $meta ? wp_json_encode( $meta ) : null,
				'created_at' => memzu_now(),
			)
		);
		return (int) $wpdb->insert_id;
	}

	/**
	 * Lists events.
	 *
	 * @param array $args user_id, type, page, per_page.
	 * @return array { items, total }
	 */
	public static function query( $args = array() ) {
		global $wpdb;
		$table    = memzu_table( 'activity' );
		$per_page = isset( $args['per_page'] ) ? min( 100, max( 1, absint( $args['per_page'] ) ) ) : 20;
		$page     = isset( $args['page'] ) ? max( 1, absint( $args['page'] ) ) : 1;
		$where    = array( '1=1' );
		$params   = array();

		if ( ! empty( $args['user_id'] ) ) {
			$where[]  = 'user_id = %d';
			$params[] = absint( $args['user_id'] );
		}
		if ( ! empty( $args['type'] ) ) {
			$where[]  = 'type LIKE %s';
			$params[] = $wpdb->esc_like( sanitize_key( $args['type'] ) ) . '%';
		}

		$where_sql = implode( ' AND ', $where );
		$params[]  = $per_page;
		$params[]  = ( $page - 1 ) * $per_page;

		// $where_sql holds only fixed conditions with placeholders; the table and every value go through prepare().
		// phpcs:disable WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching, WordPress.DB.PreparedSQL.InterpolatedNotPrepared, WordPress.DB.PreparedSQLPlaceholders.ReplacementsWrongNumber, WordPress.DB.PreparedSQLPlaceholders.UnfinishedPrepare, PluginCheck.Security.DirectDB.UnescapedDBParameter
		$rows  = $wpdb->get_results( $wpdb->prepare( "SELECT * FROM %i WHERE {$where_sql} ORDER BY id DESC LIMIT %d OFFSET %d", array_merge( array( $table ), $params ) ), ARRAY_A );
		$total = (int) $wpdb->get_var( $wpdb->prepare( "SELECT COUNT(*) FROM %i WHERE {$where_sql}", array_merge( array( $table ), array_slice( $params, 0, -2 ) ) ) );
		// phpcs:enable

		$items = array();
		foreach ( (array) $rows as $row ) {
			$user    = $row['user_id'] ? get_userdata( $row['user_id'] ) : null;
			$items[] = array(
				'id'      => (int) $row['id'],
				'type'    => $row['type'],
				'message' => $row['message'],
				'user'    => $user ? array(
					'id'     => $user->ID,
					'name'   => $user->display_name,
					'avatar' => get_avatar_url( $user->ID, array( 'size' => 64 ) ),
				) : null,
				'date'    => mysql_to_rfc3339( $row['created_at'] ) . 'Z',
			);
		}

		return array(
			'items' => $items,
			'total' => $total,
		);
	}
}
