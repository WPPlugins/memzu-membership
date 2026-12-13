<?php
/**
 * Membership plans.
 *
 * @package Memzu
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Plans.
 */
class Memzu_Plans {

	/**
	 * Request cache.
	 *
	 * @var array
	 */
	private static $cache = array();

	/**
	 * Loads a plan.
	 *
	 * @param int $id Plan id.
	 * @return array|null
	 */
	public static function get( $id ) {
		$id = absint( $id );
		if ( ! $id ) {
			return null;
		}
		if ( ! array_key_exists( $id, self::$cache ) ) {
			global $wpdb;
			$table = memzu_table( 'plans' );
			// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching, WordPress.DB.PreparedSQL.InterpolatedNotPrepared -- Internal table, cached per request.
			$row               = $wpdb->get_row( $wpdb->prepare( "SELECT * FROM %i WHERE id = %d", $table, $id ), ARRAY_A );
			self::$cache[ $id ] = $row ? self::format( $row ) : null;
		}
		return self::$cache[ $id ];
	}

	/**
	 * Loads a plan by slug or id.
	 *
	 * @param string|int $ref Slug or id.
	 * @return array|null
	 */
	public static function find( $ref ) {
		if ( is_numeric( $ref ) ) {
			return self::get( $ref );
		}
		global $wpdb;
		$table = memzu_table( 'plans' );
		// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching, WordPress.DB.PreparedSQL.InterpolatedNotPrepared -- Internal table.
		$id = (int) $wpdb->get_var( $wpdb->prepare( "SELECT id FROM %i WHERE slug = %s", $table, sanitize_title( $ref ) ) );
		return $id ? self::get( $id ) : null;
	}

	/**
	 * Lists plans.
	 *
	 * @param array $args status (active|all), visibility (public|all), ids, sellable (only plans that can be bought now).
	 * @return array
	 */
	public static function all( $args = array() ) {
		global $wpdb;
		$table  = memzu_table( 'plans' );
		$where  = array( '1=1' );
		$params = array();
		$status = isset( $args['status'] ) ? $args['status'] : 'all';
		if ( 'all' !== $status ) {
			$where[]  = 'status = %s';
			$params[] = sanitize_key( $status );
		} else {
			$where[] = "status != 'deleted'";
		}
		if ( isset( $args['visibility'] ) && 'all' !== $args['visibility'] ) {
			$where[]  = 'visibility = %s';
			$params[] = sanitize_key( $args['visibility'] );
		}
		$where_sql = implode( ' AND ', $where );
		// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching, WordPress.DB.PreparedSQL.InterpolatedNotPrepared, WordPress.DB.PreparedSQLPlaceholders.ReplacementsWrongNumber, PluginCheck.Security.DirectDB.UnescapedDBParameter -- $where_sql holds only fixed conditions with placeholders; the table and every value go through prepare().
		$rows = $wpdb->get_results( $wpdb->prepare( "SELECT * FROM %i WHERE {$where_sql} ORDER BY sort_order ASC, id ASC", array_merge( array( $table ), $params ) ), ARRAY_A );
		$out  = array();
		foreach ( (array) $rows as $row ) {
			$plan                       = self::format( $row );
			self::$cache[ $plan['id'] ] = $plan;
			if ( ! empty( $args['ids'] ) && ! in_array( $plan['id'], $args['ids'], true ) ) {
				continue;
			}
			if ( ! empty( $args['sellable'] ) && ! self::sellable( $plan ) ) {
				continue;
			}
			$out[] = $plan;
		}
		return $out;
	}

	/**
	 * Plans offered on registration forms.
	 *
	 * @param int[] $ids Limit to these.
	 * @return array
	 */
	public static function for_signup( $ids = array() ) {
		return self::all(
			array(
				'sellable'   => true,
				'status'     => 'active',
				'visibility' => $ids ? 'all' : 'public',
				'ids'        => $ids,
			)
		);
	}

	/**
	 * Shapes a DB row.
	 *
	 * @param array $row Row.
	 * @return array
	 */
	public static function format( $row ) {
		$features = json_decode( (string) $row['features'], true );
		$plan     = array(
			'id'            => (int) $row['id'],
			'name'          => $row['name'],
			'slug'          => $row['slug'],
			'description'   => (string) $row['description'],
			'type'          => $row['type'],
			'price'         => (float) $row['price'],
			'duration'      => (int) $row['duration'],
			'duration_unit' => $row['duration_unit'],
			'role'          => $row['role'],
			'features'      => is_array( $features ) ? array_values( $features ) : array(),
			'color'         => $row['color'],
			'featured'      => (bool) $row['featured'],
			'visibility'    => $row['visibility'],
			'status'        => $row['status'],
			'redirect_url'  => $row['redirect_url'],
			'sort_order'    => (int) $row['sort_order'],
		);
		if ( 'free' === $plan['type'] ) {
			$plan['price'] = 0.0;
		}
		$plan['price_label']  = self::price_label( $plan );
		$plan['period_label'] = self::period_label( $plan );
		$free                 = self::is_free( $plan );
		// Short texts for the pricing table and the plan picker.
		$plan['price_note'] = $free ? __( 'forever', 'memzu-membership' ) : ( $plan['duration'] > 0
			/* translators: %s: duration */
			? sprintf( __( 'for %s', 'memzu-membership' ), $plan['period_label'] )
			: __( 'one-time, lifetime access', 'memzu-membership' ) );
		$plan['extra']      = '';
		$plan['badge']      = '';
		$plan['cta']        = $free ? __( 'Join for free', 'memzu-membership' ) : __( 'Get started', 'memzu-membership' );

		/**
		 * A plan as the rest of Memzu sees it. Add-ons add their own keys here.
		 *
		 * @param array $plan Plan.
		 * @param array $row  Database row.
		 */
		return (array) apply_filters( 'memzu_plan', $plan, $row );
	}

	/**
	 * Whether a plan can be bought now: it is active and its type is one Memzu can sell.
	 * A plan of a type that is no longer available (for example after an add-on is removed)
	 * keeps its members but is not offered.
	 *
	 * @param array|null $plan Plan.
	 * @return bool
	 */
	public static function sellable( $plan ) {
		return $plan && 'active' === $plan['status'] && in_array( $plan['type'], self::types(), true );
	}

	/**
	 * Whether a plan costs nothing.
	 *
	 * @param array $plan Plan.
	 * @return bool
	 */
	public static function is_free( $plan ) {
		$free = 'free' === $plan['type'] || $plan['price'] <= 0;
		/**
		 * Whether a plan costs nothing.
		 *
		 * @param bool  $free Free.
		 * @param array $plan Plan.
		 */
		return (bool) apply_filters( 'memzu_plan_is_free', $free, $plan );
	}

	/**
	 * Plan types that can be created: free and one time (lifetime or a fixed length).
	 * Extensions can add more.
	 *
	 * @return string[]
	 */
	public static function types() {
		return (array) apply_filters( 'memzu_plan_types', array( 'free', 'one_time' ) );
	}

	/**
	 * "every 3 months" style label.
	 *
	 * @param array $plan Plan.
	 * @return string
	 */
	public static function period_label( $plan ) {
		$label = __( 'lifetime', 'memzu-membership' );
		if ( $plan['duration'] > 0 ) {
			$label = self::length_label( $plan['duration'], $plan['duration_unit'] );
		}
		/**
		 * Length of a plan, such as "3 months" or "lifetime".
		 *
		 * @param string $label Label.
		 * @param array  $plan  Plan.
		 */
		return (string) apply_filters( 'memzu_plan_period_label', $label, $plan );
	}

	/**
	 * "3 months" style label.
	 *
	 * @param int    $n    Count.
	 * @param string $unit day|week|month|year.
	 * @return string
	 */
	public static function length_label( $n, $unit ) {
		$n     = (int) $n;
		$units = array(
			/* translators: %d: number of days */
			'day'   => _n( '%d day', '%d days', $n, 'memzu-membership' ),
			/* translators: %d: number of weeks */
			'week'  => _n( '%d week', '%d weeks', $n, 'memzu-membership' ),
			/* translators: %d: number of months */
			'month' => _n( '%d month', '%d months', $n, 'memzu-membership' ),
			/* translators: %d: number of years */
			'year'  => _n( '%d year', '%d years', $n, 'memzu-membership' ),
		);
		$text  = isset( $units[ $unit ] ) ? $units[ $unit ] : $units['day'];
		return sprintf( $text, $n );
	}

	/**
	 * "$49 for 1 year" style label.
	 *
	 * @param array $plan Plan.
	 * @return string
	 */
	public static function price_label( $plan ) {
		if ( self::is_free( $plan ) ) {
			$label = __( 'Free', 'memzu-membership' );
		} elseif ( $plan['duration'] > 0 ) {
			/* translators: 1: price, 2: duration */
			$label = sprintf( __( '%1$s for %2$s', 'memzu-membership' ), memzu_price( $plan['price'] ), self::period_label( $plan ) );
		} else {
			/* translators: %s: price */
			$label = sprintf( __( '%s once', 'memzu-membership' ), memzu_price( $plan['price'] ) );
		}
		/**
		 * Price of a plan as shown to members.
		 *
		 * @param string $label Label.
		 * @param array  $plan  Plan.
		 */
		return (string) apply_filters( 'memzu_plan_price_label', $label, $plan );
	}

	/**
	 * End date of a new period starting at $from.
	 *
	 * @param array $plan Plan.
	 * @param int   $from Start timestamp.
	 * @param array $args Details of the activation, passed on to the filter.
	 * @return string|null MySQL UTC date or null for lifetime.
	 */
	public static function expiry( $plan, $from, $args = array() ) {
		$expires = null;
		if ( $plan['duration'] > 0 ) {
			$unit    = in_array( $plan['duration_unit'], array( 'day', 'week', 'month', 'year' ), true ) ? $plan['duration_unit'] : 'day';
			$expires = gmdate( 'Y-m-d H:i:s', strtotime( '+' . (int) $plan['duration'] . ' ' . $unit, $from ) );
		}
		/**
		 * End date of a membership period.
		 *
		 * @param string|null $expires MySQL UTC date or null for lifetime.
		 * @param array       $plan    Plan.
		 * @param int         $from    Start timestamp.
		 * @param array       $args    Activation details.
		 */
		return apply_filters( 'memzu_plan_expiry', $expires, $plan, $from, (array) $args );
	}

	/**
	 * Inserts or updates a plan.
	 *
	 * @param array $data Raw data.
	 * @param int   $id   Plan id for updates.
	 * @return int Plan id.
	 */
	public static function save( $data, $id = 0 ) {
		global $wpdb;
		$table = memzu_table( 'plans' );
		$type  = isset( $data['type'] ) && in_array( $data['type'], self::types(), true ) ? $data['type'] : 'free';
		// An existing plan keeps its type even when that type can no longer be created (for example after an extension that added it is removed).
		$old = $id ? self::get( $id ) : null;
		if ( $old && isset( $data['type'] ) && $data['type'] === $old['type'] ) {
			$type = $old['type'];
		}
		$name  = isset( $data['name'] ) ? sanitize_text_field( $data['name'] ) : '';
		$name  = $name ? $name : __( 'Untitled plan', 'memzu-membership' );
		$name  = function_exists( 'mb_substr' ) ? mb_substr( $name, 0, 190, 'UTF-8' ) : substr( $name, 0, 190 );
		$slug  = self::make_slug( isset( $data['slug'] ) && $data['slug'] ? (string) $data['slug'] : $name );
		$role  = isset( $data['role'] ) ? sanitize_key( $data['role'] ) : '';
		$role  = $role && get_role( $role ) ? Memzu_Registration::safe_role( $role ) : '';

		$features = array();
		if ( isset( $data['features'] ) && is_array( $data['features'] ) ) {
			foreach ( array_slice( $data['features'], 0, 30 ) as $feature ) {
				$feature = sanitize_text_field( is_array( $feature ) && isset( $feature['text'] ) ? $feature['text'] : (string) $feature );
				if ( '' !== $feature ) {
					$features[] = $feature;
				}
			}
		}

		$color = isset( $data['color'] ) ? sanitize_hex_color( $data['color'] ) : '';
		$row   = array(
			'name'             => $name,
			'slug'             => self::unique_slug( $slug, $id ),
			'description'      => isset( $data['description'] ) ? sanitize_textarea_field( $data['description'] ) : '',
			'type'             => $type,
			'price'            => 'free' === $type ? 0 : max( 0, round( (float) ( isset( $data['price'] ) ? $data['price'] : 0 ), 2 ) ),
			'duration'         => isset( $data['duration'] ) ? min( 3650, absint( $data['duration'] ) ) : 0,
			'duration_unit'    => isset( $data['duration_unit'] ) && in_array( $data['duration_unit'], array( 'day', 'week', 'month', 'year' ), true ) ? $data['duration_unit'] : 'day',
			'role'             => $role,
			'features'         => wp_json_encode( $features ),
			'color'            => $color ? $color : '',
			'featured'         => ! empty( $data['featured'] ) && filter_var( $data['featured'], FILTER_VALIDATE_BOOLEAN ) ? 1 : 0,
			'visibility'       => isset( $data['visibility'] ) && 'hidden' === $data['visibility'] ? 'hidden' : 'public',
			'status'           => isset( $data['status'] ) && 'archived' === $data['status'] ? 'archived' : 'active',
			'redirect_url'     => isset( $data['redirect_url'] ) ? esc_url_raw( $data['redirect_url'] ) : '',
		);

		/**
		 * Plan columns about to be saved; add-ons add their own.
		 *
		 * @param array $row  Columns.
		 * @param array $data Submitted data.
		 * @param int   $id   Plan (0 for a new one).
		 */
		$row = (array) apply_filters( 'memzu_plan_row', $row, $data, $id );

		// phpcs:disable WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching -- Custom table.
		if ( $id ) {
			$wpdb->update( $table, $row, array( 'id' => absint( $id ) ) );
		} else {
			// phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared -- Internal table.
			$row['sort_order'] = (int) $wpdb->get_var( $wpdb->prepare( "SELECT COALESCE(MAX(sort_order),0)+1 FROM %i", $table ) );
			$row['created_at'] = memzu_now();
			$wpdb->insert( $table, $row );
			$id = (int) $wpdb->insert_id;
		}
		// phpcs:enable
		unset( self::$cache[ $id ] );
		return (int) $id;
	}

	/**
	 * Unique slug.
	 *
	 * @param string $slug Slug.
	 * @param int    $id   Own id.
	 * @return string
	 */
	private static function unique_slug( $slug, $id ) {
		global $wpdb;
		$table = memzu_table( 'plans' );
		$slug  = $slug ? $slug : 'plan';
		$base  = $slug;
		$i     = 1;
		// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching, WordPress.DB.PreparedSQL.InterpolatedNotPrepared -- Internal table.
		while ( $wpdb->get_var( $wpdb->prepare( "SELECT id FROM %i WHERE slug = %s AND id != %d AND status != 'deleted'", $table, $slug, $id ) ) ) {
			++$i;
			$slug = $base . '-' . $i;
		}
		return $slug;
	}

	/**
	 * Slug that fits the database column. Non-Latin names (Bangla, Arabic…) are stored
	 * percent-encoded and grow about nine times longer, so shorten them a whole letter at a time.
	 *
	 * @param string $source Name or requested slug.
	 * @return string
	 */
	private static function make_slug( $source ) {
		$slug = sanitize_title( $source );
		while ( strlen( $slug ) > 170 && function_exists( 'mb_substr' ) && mb_strlen( $source, 'UTF-8' ) > 1 ) {
			$source = mb_substr( $source, 0, mb_strlen( $source, 'UTF-8' ) - 1, 'UTF-8' );
			$slug   = sanitize_title( $source );
		}
		return strlen( $slug ) > 170 ? 'plan' : $slug;
	}

	/**
	 * Saves the display order.
	 *
	 * @param int[] $ids Ordered ids.
	 */
	public static function reorder( $ids ) {
		global $wpdb;
		foreach ( memzu_int_list( $ids ) as $i => $id ) {
			// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching -- Custom table.
			$wpdb->update( memzu_table( 'plans' ), array( 'sort_order' => $i ), array( 'id' => $id ) );
		}
	}

	/**
	 * Deletes a plan without members, otherwise archives it.
	 *
	 * @param int $id Plan.
	 * @return string deleted|archived
	 */
	public static function delete( $id ) {
		global $wpdb;
		$members = memzu_table( 'memberships' );
		// phpcs:disable WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching, WordPress.DB.PreparedSQL.InterpolatedNotPrepared -- Custom tables.
		$count = (int) $wpdb->get_var( $wpdb->prepare( "SELECT COUNT(*) FROM %i WHERE plan_id = %d", $members, $id ) );
		if ( $count ) {
			$wpdb->update( memzu_table( 'plans' ), array( 'status' => 'archived' ), array( 'id' => absint( $id ) ) );
			$result = 'archived';
		} else {
			$wpdb->delete( memzu_table( 'plans' ), array( 'id' => absint( $id ) ) );
			$result = 'deleted';
		}
		// phpcs:enable
		unset( self::$cache[ $id ] );
		return $result;
	}

	/**
	 * Active member counts per plan.
	 *
	 * @return array plan_id => count
	 */
	public static function member_counts() {
		global $wpdb;
		$out = array();
		foreach ( Memzu_Memberships::count_by_plan( Memzu_Memberships::live_statuses() ) as $plan_id => $count ) {
			$out[ (int) $plan_id ] = (int) $count;
		}
		return $out;
	}
}
