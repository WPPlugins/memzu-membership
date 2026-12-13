<?php
/**
 * Member ↔ plan relationships, access checks, roles and expiry.
 *
 * @package Memzu
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Memberships.
 */
class Memzu_Memberships {

	/**
	 * Hooks.
	 */
	public static function init() {
		add_action( 'memzu_hourly', array( __CLASS__, 'process_expirations' ) );
		add_action( 'memzu_daily', array( __CLASS__, 'send_reminders' ) );
		// Unless the site allows several plans at once, a new plan replaces the old one (upgrade / downgrade).
		add_action( 'memzu_membership_started', array( __CLASS__, 'end_other_plans' ), 10, 2 );
	}

	/**
	 * Status labels.
	 *
	 * @return array
	 */
	public static function statuses() {
		/**
		 * Membership statuses and their labels.
		 *
		 * @param array $statuses Status => label.
		 */
		return (array) apply_filters(
			'memzu_membership_statuses',
			array(
				'active'    => __( 'Active', 'memzu-membership' ),
				'pending'   => __( 'Pending', 'memzu-membership' ),
				'cancelled' => __( 'Cancelled', 'memzu-membership' ),
				'expired'   => __( 'Expired', 'memzu-membership' ),
			)
		);
	}

	/**
	 * Statuses that give access (a cancelled membership also keeps access until its end date).
	 *
	 * @return string[]
	 */
	public static function live_statuses() {
		/**
		 * Statuses that give access.
		 *
		 * @param string[] $statuses Statuses.
		 */
		return array_values( array_map( 'sanitize_key', (array) apply_filters( 'memzu_live_statuses', array( 'active' ) ) ) );
	}

	/**
	 * Whether a new plan replaces the member's other plans (Settings → Memberships → "Members can hold several plans at once" is off).
	 *
	 * @return bool
	 */
	public static function one_plan_per_member() {
		return ! memzu_get( 'memberships.allow_multiple', false );
	}

	/**
	 * Ends the member's other plans when one starts, unless the site allows several plans at once.
	 *
	 * @param int $id      Membership that started.
	 * @param int $user_id User.
	 */
	public static function end_other_plans( $id, $user_id ) {
		if ( ! self::one_plan_per_member() ) {
			return;
		}
		$keep = array_merge( self::live_statuses(), array( 'cancelled', 'pending' ) );
		foreach ( self::for_user( $user_id ) as $other ) {
			if ( $other['id'] !== (int) $id && in_array( $other['status'], $keep, true ) ) {
				self::end( $other['id'], 'expired', false, __( 'Replaced by a new plan', 'memzu-membership' ) );
			}
		}
	}

	/**
	 * Number of distinct members per plan, for memberships in the given statuses.
	 *
	 * @param string[] $statuses Statuses.
	 * @return array plan_id => count
	 */
	public static function count_by_plan( $statuses ) {
		global $wpdb;
		$in = self::placeholders( $statuses );
		// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching, WordPress.DB.PreparedSQL.InterpolatedNotPrepared, WordPress.DB.PreparedSQLPlaceholders.ReplacementsWrongNumber, PluginCheck.Security.DirectDB.UnescapedDBParameter -- $in is a list of %s placeholders; the table and statuses go through prepare().
		$rows = $wpdb->get_results( $wpdb->prepare( "SELECT plan_id AS k, COUNT(DISTINCT user_id) AS c FROM %i WHERE status IN ({$in}) GROUP BY plan_id", array_merge( array( memzu_table( 'memberships' ) ), $statuses ) ), ARRAY_A );
		$out  = array();
		foreach ( (array) $rows as $row ) {
			$out[ $row['k'] ] = (int) $row['c'];
		}
		return $out;
	}

	/**
	 * SQL list of placeholders for statuses, such as "%s,%s".
	 *
	 * @param string[] $statuses Statuses.
	 * @return string
	 */
	public static function placeholders( $statuses ) {
		return implode( ',', array_fill( 0, max( 1, count( $statuses ) ), '%s' ) );
	}

	/**
	 * Raw row.
	 *
	 * @param int $id Membership.
	 * @return array|null
	 */
	public static function row( $id ) {
		global $wpdb;
		$table = memzu_table( 'memberships' );
		// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching, WordPress.DB.PreparedSQL.InterpolatedNotPrepared -- Internal table.
		$row = $wpdb->get_row( $wpdb->prepare( "SELECT * FROM %i WHERE id = %d", $table, $id ), ARRAY_A );
		return $row ? $row : null;
	}

	/**
	 * Formatted membership.
	 *
	 * @param int $id Membership.
	 * @return array|null
	 */
	public static function get( $id ) {
		$row = self::row( $id );
		return $row ? self::format( $row ) : null;
	}

	/**
	 * Shapes a row.
	 *
	 * @param array $row Row.
	 * @return array
	 */
	public static function format( $row ) {
		$plan    = Memzu_Plans::get( $row['plan_id'] );
		$expires = $row['expires_at'] ? strtotime( $row['expires_at'] . ' UTC' ) : 0;
		$live    = in_array( $row['status'], self::live_statuses(), true );
		$access  = $live || ( 'cancelled' === $row['status'] && $expires > time() );
		$m       = array(
			'id'          => (int) $row['id'],
			'user_id'     => (int) $row['user_id'],
			'plan_id'     => (int) $row['plan_id'],
			'plan_name'   => $plan ? $plan['name'] : __( 'Deleted plan', 'memzu-membership' ),
			'plan_color'  => $plan && $plan['color'] ? $plan['color'] : '',
			'plan_type'   => $plan ? $plan['type'] : '',
			'price_label' => $plan ? $plan['price_label'] : '',
			'status'      => $row['status'],
			'started_at'  => $row['started_at'] ? mysql_to_rfc3339( $row['started_at'] ) . 'Z' : '',
			'expires_at'  => $row['expires_at'] ? mysql_to_rfc3339( $row['expires_at'] ) . 'Z' : '',
			'cancelled_at' => $row['cancelled_at'] ? mysql_to_rfc3339( $row['cancelled_at'] ) . 'Z' : '',
			'started_raw' => $row['started_at'],
			'expires_raw' => $row['expires_at'],
			'gateway'     => $row['gateway'],
			'auto_renew'  => (bool) $row['gateway_subscription_id'] && $live,
			'has_access'  => $access,
			'days_left'   => $expires ? max( 0, (int) ceil( ( $expires - time() ) / DAY_IN_SECONDS ) ) : null,
		);
		/**
		 * A membership as the rest of Memzu sees it.
		 *
		 * @param array $m   Membership.
		 * @param array $row Database row.
		 */
		return (array) apply_filters( 'memzu_membership', $m, $row );
	}

	/**
	 * Every membership of a user, newest first.
	 *
	 * @param int $user_id User.
	 * @return array
	 */
	public static function for_user( $user_id ) {
		global $wpdb;
		$table = memzu_table( 'memberships' );
		// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching, WordPress.DB.PreparedSQL.InterpolatedNotPrepared -- Internal table.
		$rows = $wpdb->get_results( $wpdb->prepare( "SELECT * FROM %i WHERE user_id = %d ORDER BY id DESC", $table, $user_id ), ARRAY_A );
		return array_map( array( __CLASS__, 'format' ), (array) $rows );
	}

	/**
	 * Plan ids the user currently has access to.
	 *
	 * @param int $user_id User.
	 * @return int[]
	 */
	public static function active_plan_ids( $user_id ) {
		static $cache = array();
		if ( ! $user_id ) {
			return array();
		}
		if ( ! isset( $cache[ $user_id ] ) ) {
			$ids = array();
			foreach ( self::for_user( $user_id ) as $m ) {
				if ( $m['has_access'] ) {
					$ids[] = $m['plan_id'];
				}
			}
			$cache[ $user_id ] = array_values( array_unique( $ids ) );
		}
		return $cache[ $user_id ];
	}

	/**
	 * Whether a user has access to any of the plans (or any plan when empty).
	 *
	 * @param int   $user_id  User.
	 * @param int[] $plan_ids Plans.
	 * @return bool
	 */
	public static function has_access( $user_id, $plan_ids = array() ) {
		$active = self::active_plan_ids( $user_id );
		return $plan_ids ? (bool) array_intersect( $active, $plan_ids ) : (bool) $active;
	}

	/**
	 * Creates a membership.
	 *
	 * @param int    $user_id User.
	 * @param int    $plan_id Plan.
	 * @param string $status  pending, or a status that gives access (see live_statuses()).
	 * @param array  $args    gateway, gateway_subscription_id, expires_at.
	 * @return int
	 */
	public static function create( $user_id, $plan_id, $status = 'pending', $args = array() ) {
		global $wpdb;
		$plan = Memzu_Plans::get( $plan_id );
		if ( ! $plan || ! get_userdata( $user_id ) ) {
			return 0;
		}
		// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery -- Custom table.
		$wpdb->insert(
			memzu_table( 'memberships' ),
			array(
				'user_id'                 => absint( $user_id ),
				'plan_id'                 => absint( $plan_id ),
				'status'                  => 'pending',
				'gateway'                 => isset( $args['gateway'] ) ? sanitize_key( $args['gateway'] ) : '',
				'gateway_subscription_id' => isset( $args['gateway_subscription_id'] ) ? sanitize_text_field( $args['gateway_subscription_id'] ) : '',
				'created_at'              => memzu_now(),
				'updated_at'              => memzu_now(),
			)
		);
		$id = (int) $wpdb->insert_id;

		Memzu_Activity::log( 'membership.created', $user_id, sprintf( /* translators: %s: plan */ __( 'Started signing up for %s', 'memzu-membership' ), $plan['name'] ), array( 'membership' => $id ) );

		if ( in_array( $status, self::live_statuses(), true ) ) {
			self::activate(
				$id,
				array(
					'status'     => $status,
					'expires_at' => isset( $args['expires_at'] ) ? $args['expires_at'] : false,
				)
			);
		}
		return $id;
	}

	/**
	 * Updates columns.
	 *
	 * @param int   $id   Membership.
	 * @param array $data Columns.
	 */
	public static function update( $id, $data ) {
		global $wpdb;
		$data['updated_at'] = memzu_now();
		// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching -- Custom table.
		$wpdb->update( memzu_table( 'memberships' ), $data, array( 'id' => absint( $id ) ) );
	}

	/**
	 * Activates or renews a membership.
	 *
	 * @param int   $id   Membership.
	 * @param array $args status (requested status), renew (bool), expires_at (string|null|false = compute), notify (bool), meta (payment details).
	 * @return bool
	 */
	public static function activate( $id, $args = array() ) {
		$row = self::row( $id );
		if ( ! $row ) {
			return false;
		}
		$plan = Memzu_Plans::get( $row['plan_id'] );
		if ( ! $plan ) {
			return false;
		}

		$renew  = ! empty( $args['renew'] );
		$base   = time();
		$expiry = $row['expires_at'] ? strtotime( $row['expires_at'] . ' UTC' ) : 0;
		if ( $renew && $expiry > $base ) {
			$base = $expiry; // Extend from the current end date.
		}

		if ( isset( $args['expires_at'] ) && false !== $args['expires_at'] ) {
			$expires = $args['expires_at'];
		} else {
			$expires = Memzu_Plans::expiry( $plan, $base, $args );
		}

		$was_active = in_array( $row['status'], self::live_statuses(), true );
		/**
		 * Status a membership gets when it starts or renews.
		 *
		 * @param string $status 'active'.
		 * @param array  $plan   Plan.
		 * @param array  $args   Activation details.
		 */
		$status = (string) apply_filters( 'memzu_activation_status', 'active', $plan, $args );
		$status = in_array( $status, self::live_statuses(), true ) ? $status : 'active';

		self::update(
			$id,
			array(
				'status'       => $status,
				'started_at'   => $row['started_at'] ? $row['started_at'] : memzu_now(),
				'expires_at'   => $expires,
				'cancelled_at' => null,
				'reminded'     => 0,
			)
		);

		/**
		 * A membership started or renewed (before roles are updated and emails sent).
		 *
		 * @param int   $id      Membership.
		 * @param int   $user_id User.
		 * @param array $plan    Plan.
		 */
		do_action( 'memzu_membership_started', (int) $id, (int) $row['user_id'], $plan );

		self::sync_roles( (int) $row['user_id'] );

		if ( ! $was_active || $renew ) {
			$sentence = $expires
				/* translators: %s: date */
				? sprintf( __( 'It is valid until %s.', 'memzu-membership' ), memzu_date( $expires ) )
				: __( 'It never expires.', 'memzu-membership' );
			/**
			 * Sentence about the end date in the "membership activated" email.
			 *
			 * @param string      $sentence Sentence.
			 * @param string|null $expires  End date.
			 * @param array       $plan     Plan.
			 * @param array       $row      Membership row.
			 */
			$sentence = (string) apply_filters( 'memzu_expiry_sentence', $sentence, $expires, $plan, $row );
			if ( ! isset( $args['notify'] ) || $args['notify'] ) {
				Memzu_Emails::send(
					'membership_activated',
					(int) $row['user_id'],
					array(
						'plan_name'       => $plan['name'],
						'expires_at'      => $expires ? memzu_date( $expires ) : '',
						'expiry_sentence' => $sentence,
					)
				);
			}
			Memzu_Activity::log(
				$renew ? 'membership.renewed' : 'membership.activated',
				(int) $row['user_id'],
				/* translators: %s: plan */
				sprintf( $renew ? __( '%s membership renewed', 'memzu-membership' ) : __( '%s membership activated', 'memzu-membership' ), $plan['name'] ),
				array( 'membership' => (int) $id )
			);
			do_action( 'memzu_membership_activated', (int) $id, (int) $row['user_id'], $plan );
		}
		return true;
	}

	/**
	 * Cancels a membership. Access continues until the paid period ends unless $now.
	 *
	 * @param int  $id    Membership.
	 * @param bool $now   End access immediately.
	 * @param bool $notify Send email.
	 * @return bool
	 */
	public static function cancel( $id, $now = false, $notify = true ) {
		$row = self::row( $id );
		if ( ! $row || in_array( $row['status'], array( 'expired', 'cancelled' ), true ) && ! $now ) {
			return false;
		}
		$plan = Memzu_Plans::get( $row['plan_id'] );

		if ( $row['gateway_subscription_id'] ) {
			/**
			 * Stops an automatic subscription at the gateway.
			 *
			 * @param string $gateway         Gateway id.
			 * @param string $subscription_id Subscription id at the gateway.
			 * @param bool   $now             End immediately (otherwise at period end).
			 */
			do_action( 'memzu_cancel_gateway_subscription', $row['gateway'], $row['gateway_subscription_id'], $now );
		}

		$expires = $row['expires_at'] ? strtotime( $row['expires_at'] . ' UTC' ) : 0;
		/**
		 * Whether cancelling ends access at once instead of at the end of the paid period.
		 *
		 * @param bool  $now Ends now.
		 * @param array $row Membership row.
		 */
		$now = (bool) apply_filters( 'memzu_cancel_ends_now', $now || ! $expires || $expires <= time() || 'pending' === $row['status'], $row );
		if ( $now ) {
			return self::end( $id, 'expired', $notify, __( 'Cancelled', 'memzu-membership' ), true );
		}

		self::update(
			$id,
			array(
				'status'       => 'cancelled',
				'cancelled_at' => memzu_now(),
			)
		);
		if ( $notify && $plan ) {
			Memzu_Emails::send(
				'membership_cancelled',
				(int) $row['user_id'],
				array(
					'plan_name'       => $plan['name'],
					/* translators: %s: date */
					'expiry_sentence' => sprintf( __( 'You keep access until %s.', 'memzu-membership' ), memzu_date( $row['expires_at'] ) ),
				)
			);
		}
		Memzu_Activity::log( 'membership.cancelled', (int) $row['user_id'], sprintf( /* translators: %s: plan */ __( '%s membership cancelled', 'memzu-membership' ), $plan ? $plan['name'] : '' ) );
		do_action( 'memzu_membership_cancelled', (int) $id, (int) $row['user_id'] );
		return true;
	}

	/**
	 * Ends access now.
	 *
	 * @param int    $id        Membership.
	 * @param string $status    expired.
	 * @param bool   $notify    Email.
	 * @param string $reason    Log reason.
	 * @param bool   $cancelled Whether it was a cancellation.
	 * @return bool
	 */
	public static function end( $id, $status = 'expired', $notify = true, $reason = '', $cancelled = false ) {
		$row = self::row( $id );
		if ( ! $row ) {
			return false;
		}
		$plan = Memzu_Plans::get( $row['plan_id'] );
		self::update(
			$id,
			array(
				'status'       => $status,
				'expires_at'   => 'pending' === $row['status'] ? $row['expires_at'] : memzu_now(),
				'cancelled_at' => $cancelled ? memzu_now() : $row['cancelled_at'],
			)
		);
		self::sync_roles( (int) $row['user_id'] );

		if ( 'pending' !== $row['status'] && $plan ) {
			if ( $notify ) {
				Memzu_Emails::send( $cancelled ? 'membership_cancelled' : 'membership_expired', (int) $row['user_id'], array( 'plan_name' => $plan['name'], 'expiry_sentence' => '' ) );
			}
			Memzu_Activity::log( 'membership.ended', (int) $row['user_id'], trim( sprintf( /* translators: %s: plan */ __( '%s membership ended', 'memzu-membership' ), $plan['name'] ) . ( $reason ? ' · ' . $reason : '' ) ) );
			do_action( 'memzu_membership_ended', (int) $id, (int) $row['user_id'] );
		}
		return true;
	}

	/**
	 * Adds roles of active plans and removes roles Memzu granted for plans that ended.
	 *
	 * @param int $user_id User.
	 */
	public static function sync_roles( $user_id ) {
		$user = get_userdata( $user_id );
		if ( ! $user ) {
			return;
		}
		$granted = (array) get_user_meta( $user_id, 'memzu_granted_roles', true );
		$granted = array_filter( $granted );
		$want    = array();

		global $wpdb;
		$table = memzu_table( 'memberships' );
		// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching, WordPress.DB.PreparedSQL.InterpolatedNotPrepared -- Internal table.
		$rows = $wpdb->get_results( $wpdb->prepare( "SELECT * FROM %i WHERE user_id = %d", $table, $user_id ), ARRAY_A );
		foreach ( (array) $rows as $row ) {
			$m = self::format( $row );
			if ( $m['has_access'] ) {
				$plan = Memzu_Plans::get( $m['plan_id'] );
				if ( $plan && $plan['role'] ) {
					$want[] = $plan['role'];
				}
			}
		}
		$want = array_unique( $want );

		foreach ( $want as $role ) {
			if ( ! in_array( $role, (array) $user->roles, true ) ) {
				$user->add_role( $role );
				$granted[] = $role;
			}
		}
		foreach ( $granted as $i => $role ) {
			if ( ! in_array( $role, $want, true ) ) {
				$user->remove_role( $role );
				unset( $granted[ $i ] );
			}
		}

		// Never leave a member without any role.
		if ( ! $user->roles ) {
			$fallback = memzu_get( 'memberships.expired_role' );
			$fallback = $fallback && get_role( $fallback ) ? $fallback : memzu_get( 'registration.default_role', 'subscriber' );
			$user->add_role( Memzu_Registration::safe_role( $fallback ) );
		}

		update_user_meta( $user_id, 'memzu_granted_roles', array_values( array_unique( $granted ) ) );
	}

	/**
	 * Activates free memberships that waited for the account to be approved.
	 *
	 * @param int $user_id User.
	 */
	public static function activate_pending_free( $user_id ) {
		foreach ( self::for_user( $user_id ) as $m ) {
			if ( 'pending' === $m['status'] && 'free' === $m['gateway'] ) {
				self::activate( $m['id'] );
			}
		}
	}

	/**
	 * Expires memberships whose period ended (hourly).
	 */
	public static function process_expirations() {
		global $wpdb;
		$table = memzu_table( 'memberships' );
		$grace = (int) memzu_get( 'memberships.grace_days', 0 );
		// Automatic renewals arrive from the gateway a little after the period ends; give them an extra day.
		$cut_local = gmdate( 'Y-m-d H:i:s', time() - $grace * DAY_IN_SECONDS );
		$cut_auto  = gmdate( 'Y-m-d H:i:s', time() - ( $grace + 1 ) * DAY_IN_SECONDS );
		$statuses = array_merge( self::live_statuses(), array( 'cancelled' ) );
		$in       = self::placeholders( $statuses );
		// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching, WordPress.DB.PreparedSQL.InterpolatedNotPrepared, WordPress.DB.PreparedSQLPlaceholders.ReplacementsWrongNumber, PluginCheck.Security.DirectDB.UnescapedDBParameter -- $in is a list of %s placeholders; every value goes through prepare().
		$ids = $wpdb->get_col( $wpdb->prepare( "SELECT id FROM %i WHERE status IN ({$in}) AND expires_at IS NOT NULL AND ( (gateway_subscription_id != '' AND expires_at < %s) OR (gateway_subscription_id = '' AND expires_at < %s) ) LIMIT 200", array_merge( array( $table ), $statuses, array( $cut_auto, $cut_local ) ) ) );
		foreach ( (array) $ids as $id ) {
			$row = self::row( $id );
			self::end( (int) $id, 'expired', 'cancelled' !== $row['status'] );
		}
	}

	/**
	 * Emails members whose non-renewing membership ends soon (daily).
	 */
	public static function send_reminders() {
		global $wpdb;
		$days = (int) memzu_get( 'memberships.reminder_days', 7 );
		if ( $days < 1 ) {
			return;
		}
		$table = memzu_table( 'memberships' );
		$limit = gmdate( 'Y-m-d H:i:s', time() + $days * DAY_IN_SECONDS );
		// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching, WordPress.DB.PreparedSQL.InterpolatedNotPrepared -- Internal table.
		$rows = $wpdb->get_results( $wpdb->prepare( "SELECT * FROM %i WHERE status IN ('active','cancelled') AND reminded = 0 AND expires_at IS NOT NULL AND expires_at > %s AND expires_at < %s AND (gateway_subscription_id = '' OR status = 'cancelled') LIMIT 200", $table, memzu_now(), $limit ), ARRAY_A );
		foreach ( (array) $rows as $row ) {
			$plan = Memzu_Plans::get( $row['plan_id'] );
			if ( $plan && 'free' !== $plan['type'] ) {
				Memzu_Emails::send(
					'membership_expiring',
					(int) $row['user_id'],
					array(
						'plan_name'  => $plan['name'],
						'expires_at' => memzu_date( $row['expires_at'] ),
						'renew_url'  => memzu_page_url( 'checkout', array( 'plan' => $plan['slug'], 'renew' => $row['id'] ) ),
					)
				);
			}
			self::update( (int) $row['id'], array( 'reminded' => 1 ) );
		}
	}

	/**
	 * Admin listing.
	 *
	 * @param array $args status, plan_id, page, per_page.
	 * @return array
	 */
	public static function query( $args ) {
		global $wpdb;
		$table  = memzu_table( 'memberships' );
		$where  = array( '1=1' );
		$params = array();
		if ( ! empty( $args['status'] ) ) {
			$where[]  = 'status = %s';
			$params[] = sanitize_key( $args['status'] );
		}
		if ( ! empty( $args['plan_id'] ) ) {
			$where[]  = 'plan_id = %d';
			$params[] = absint( $args['plan_id'] );
		}
		$where_sql = implode( ' AND ', $where );
		// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching, WordPress.DB.PreparedSQL.InterpolatedNotPrepared, WordPress.DB.PreparedSQLPlaceholders.ReplacementsWrongNumber, PluginCheck.Security.DirectDB.UnescapedDBParameter -- $where_sql holds only fixed conditions with placeholders; the table and every value go through prepare().
		$rows = $wpdb->get_results( $wpdb->prepare( "SELECT * FROM %i WHERE {$where_sql} ORDER BY id DESC LIMIT 500", array_merge( array( $table ), $params ) ), ARRAY_A );
		return array_map( array( __CLASS__, 'format' ), (array) $rows );
	}
}
