<?php
/**
 * REST API for the admin app (memzu/v1).
 *
 * Every admin route requires the memzu_manage capability (or manage_options) and the
 * standard REST cookie nonce.
 *
 * @package Memzu
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * REST.
 */
class Memzu_Rest {

	const NS = 'memzu/v1';

	/**
	 * Hooks.
	 */
	public static function init() {
		add_action( 'rest_api_init', array( __CLASS__, 'routes' ) );
	}

	/**
	 * Permission check for admin routes.
	 *
	 * @return bool
	 */
	public static function can() {
		return memzu_can_manage();
	}

	/**
	 * Whether the current user may change this user, with WordPress's own capability check.
	 *
	 * @param int    $user_id User.
	 * @param string $cap     edit_user|delete_user|promote_user.
	 * @return true|WP_Error
	 */
	public static function can_user( $user_id, $cap = 'edit_user' ) {
		if ( ! current_user_can( $cap, (int) $user_id ) ) {
			return new WP_Error( 'memzu_forbidden', __( 'You are not allowed to change this member.', 'memzu-membership' ), array( 'status' => 403 ) );
		}
		return true;
	}

	/**
	 * Role the current user may give: one WordPress lets them assign, otherwise the safe default.
	 *
	 * @param string $role Requested role.
	 * @return string
	 */
	private static function assignable_role( $role ) {
		$role = sanitize_key( $role );
		if ( ! function_exists( 'get_editable_roles' ) ) {
			require_once ABSPATH . 'wp-admin/includes/user.php';
		}
		if ( current_user_can( 'promote_users' ) && array_key_exists( $role, get_editable_roles() ) ) {
			return $role;
		}
		return Memzu_Registration::safe_role( $role );
	}

	/**
	 * Registers a route. Every route needs the Memzu capability; routes that read or change
	 * WordPress users, or site-wide settings, also need the matching WordPress capability.
	 *
	 * @param string          $path     Path.
	 * @param string          $methods  Methods.
	 * @param callable|string $callback Callback.
	 * @param string          $cap      Extra WordPress capability (for example list_users).
	 */
	public static function route( $path, $methods, $callback, $cap = '' ) {
		register_rest_route(
			self::NS,
			$path,
			array(
				'methods'             => $methods,
				'callback'            => is_string( $callback ) ? array( __CLASS__, $callback ) : $callback,
				'permission_callback' => static function () use ( $cap ) {
					return self::can() && ( '' === $cap || current_user_can( $cap ) );
				},
			)
		);
	}

	/**
	 * Routes.
	 */
	public static function routes() {
		self::route( '/dashboard', 'GET', 'dashboard', 'list_users' );
		self::route( '/search', 'GET', 'search', 'list_users' );
		self::route( '/activity', 'GET', 'activity', 'list_users' );
		self::route( '/queue', 'GET', 'queue', 'list_users' );

		self::route( '/members', 'GET', 'members', 'list_users' );
		self::route( '/members', 'POST', 'member_create', 'create_users' );
		self::route( '/members/bulk', 'POST', 'members_bulk', 'edit_users' );
		self::route( '/members/export', 'GET', 'members_export', 'list_users' );
		self::route( '/members/(?P<id>\d+)', 'GET', 'member', 'list_users' );
		self::route( '/members/(?P<id>\d+)', 'POST', 'member_update', 'edit_users' );
		self::route( '/members/(?P<id>\d+)', 'DELETE', 'member_delete', 'delete_users' );
		self::route( '/members/(?P<id>\d+)/memberships', 'POST', 'member_grant', 'edit_users' );
		self::route( '/memberships/(?P<id>\d+)', 'POST', 'membership_action', 'edit_users' );

		self::route( '/plans', 'GET', 'plans' );
		self::route( '/plans', 'POST', 'plan_save' );
		self::route( '/plans/reorder', 'POST', 'plans_reorder' );
		self::route( '/plans/(?P<id>\d+)', 'POST', 'plan_save' );
		self::route( '/plans/(?P<id>\d+)', 'DELETE', 'plan_delete' );

		self::route( '/payments', 'GET', 'payments', 'list_users' );
		self::route( '/payments/(?P<id>\d+)', 'POST', 'payment_action', 'edit_users' );

		self::route( '/forms', 'GET', 'forms' );
		self::route( '/forms', 'POST', 'form_create' );
		self::route( '/forms/(?P<id>\d+)', 'GET', 'form' );
		self::route( '/forms/(?P<id>\d+)', 'POST', 'form_save' );
		self::route( '/forms/(?P<id>\d+)', 'DELETE', 'form_delete' );
		self::route( '/forms/(?P<id>\d+)/duplicate', 'POST', 'form_duplicate' );
		self::route( '/forms/(?P<id>\d+)/place', 'POST', 'form_place' );
		self::route( '/forms/(?P<id>\d+)/status', 'POST', 'form_status' );
		self::route( '/templates', 'GET', 'templates' );
		self::route( '/templates/(?P<tpl>[a-z0-9-]+)/use', 'POST', 'template_use' );
		self::route( '/placement', 'GET', 'placement' );
		self::route( '/placement', 'POST', 'placement_save' );

		self::route( '/rules', 'GET', 'rules' );
		self::route( '/rules', 'POST', 'rules_save' );

		self::route( '/settings', 'GET', 'settings', 'manage_options' );
		self::route( '/settings', 'POST', 'settings_save', 'manage_options' );
		self::route( '/gateways/(?P<gw>[a-z0-9_]+)/check', 'POST', 'gateway_check', 'manage_options' );
		self::route( '/pages', 'POST', 'pages_create', 'publish_pages' );

		self::route( '/emails', 'GET', 'emails' );
		self::route( '/emails/preview', 'POST', 'email_preview' );
		self::route( '/emails/test', 'POST', 'email_test' );

		/**
		 * Add-ons register their own admin routes here.
		 *
		 * @param string $namespace REST namespace.
		 */
		do_action( 'memzu_rest_routes', self::NS );
	}

	/**
	 * JSON params of a request.
	 *
	 * @param WP_REST_Request $request Request.
	 * @return array
	 */
	public static function body( $request ) {
		$json = $request->get_json_params();
		return is_array( $json ) ? $json : (array) $request->get_body_params();
	}

	/* ------------------------------------------------------------------
	 * Dashboard
	 * ------------------------------------------------------------------ */

	/**
	 * Dashboard numbers.
	 *
	 * @return WP_REST_Response
	 */
	public static function dashboard() {
		global $wpdb;
		$pays    = memzu_table( 'payments' );
		$members = memzu_table( 'memberships' );
		$d30     = gmdate( 'Y-m-d H:i:s', time() - 30 * DAY_IN_SECONDS );
		$d60     = gmdate( 'Y-m-d H:i:s', time() - 60 * DAY_IN_SECONDS );

		// phpcs:disable WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching, WordPress.DB.PreparedSQL.InterpolatedNotPrepared -- Internal tables, admin only.
		$total_users = (int) $wpdb->get_var( "SELECT COUNT(*) FROM {$wpdb->users}" );
		$new_30      = (int) $wpdb->get_var( $wpdb->prepare( "SELECT COUNT(*) FROM {$wpdb->users} WHERE user_registered >= %s", $d30 ) );
		$new_prev    = (int) $wpdb->get_var( $wpdb->prepare( "SELECT COUNT(*) FROM {$wpdb->users} WHERE user_registered >= %s AND user_registered < %s", $d60, $d30 ) );
		$live        = Memzu_Memberships::live_statuses();
		$in          = Memzu_Memberships::placeholders( $live );
		// phpcs:ignore WordPress.DB.PreparedSQLPlaceholders.ReplacementsWrongNumber, PluginCheck.Security.DirectDB.UnescapedDBParameter -- $in is a list of %s placeholders; every value goes through prepare().
		$active      = (int) $wpdb->get_var( $wpdb->prepare( "SELECT COUNT(DISTINCT user_id) FROM %i WHERE status IN ({$in}) OR (status = 'cancelled' AND expires_at > UTC_TIMESTAMP())", array_merge( array( $members ), $live ) ) );
		$rev_30      = (float) $wpdb->get_var( $wpdb->prepare( "SELECT COALESCE(SUM(amount),0) FROM %i WHERE status = 'completed' AND paid_at >= %s", $pays, $d30 ) );
		$rev_prev    = (float) $wpdb->get_var( $wpdb->prepare( "SELECT COALESCE(SUM(amount),0) FROM %i WHERE status = 'completed' AND paid_at >= %s AND paid_at < %s", $pays, $d60, $d30 ) );
		$rev_all     = (float) $wpdb->get_var( $wpdb->prepare( "SELECT COALESCE(SUM(amount),0) FROM %i WHERE status = 'completed'", $pays ) );
		// phpcs:enable

		$counts = Memzu_Plans::member_counts();
		$plans  = array();
		foreach ( Memzu_Plans::all( array( 'status' => 'active' ) ) as $plan ) {
			$plans[] = array(
				'id'      => $plan['id'],
				'name'    => $plan['name'],
				'color'   => $plan['color'],
				'members' => isset( $counts[ $plan['id'] ] ) ? $counts[ $plan['id'] ] : 0,
				'price'   => $plan['price_label'],
			);
		}

		$pct = static function ( $now, $before ) {
			if ( $before <= 0 ) {
				return $now > 0 ? 100 : 0;
			}
			return round( ( $now - $before ) / $before * 100 );
		};

		$queue = self::queue_items();

		/**
		 * Dashboard data; add-ons add their own numbers.
		 *
		 * @param array $data Data.
		 */
		return rest_ensure_response(
			apply_filters(
				'memzu_rest_dashboard',
				array(
				'kpis'     => array(
					'members'     => $total_users,
					'new'         => $new_30,
					'new_delta'   => $pct( $new_30, $new_prev ),
					'active'      => $active,
					'revenue'     => $rev_30,
					'revenue_fmt' => memzu_price( $rev_30 ),
					'rev_delta'   => $pct( $rev_30, $rev_prev ),
					'lifetime'    => memzu_price( $rev_all ),
				),
				'series'   => Memzu_Payments::series( 30 ),
				'plans'    => $plans,
				'activity' => Memzu_Activity::query( array( 'per_page' => 8 ) )['items'],
				'queue'    => array(
					'total' => count( $queue ),
					'items' => array_slice( $queue, 0, 4 ),
				),
				'setup'    => self::setup_checklist(),
				'currency' => memzu_get( 'payments.currency', 'USD' ),
				)
			)
		);
	}

	/**
	 * Getting-started checklist.
	 *
	 * @return array
	 */
	private static function setup_checklist() {
		$pages   = (array) memzu_get( 'general.pages', array() );
		$missing = 0;
		foreach ( $pages as $id ) {
			if ( ! $id || 'publish' !== get_post_status( $id ) ) {
				++$missing;
			}
		}
		$paid = 0;
		foreach ( Memzu_Plans::all( array( 'status' => 'active' ) ) as $plan ) {
			if ( ! Memzu_Plans::is_free( $plan ) ) {
				++$paid;
			}
		}
		return array(
			array(
				'key'   => 'pages',
				'done'  => 0 === $missing,
				'label' => __( 'Member pages are published', 'memzu-membership' ),
				'route' => 'pages',
			),
			array(
				'key'   => 'form',
				'done'  => (bool) get_option( 'memzu_form_customized' ),
				'label' => __( 'Make the signup form yours', 'memzu-membership' ),
				'route' => 'forms',
			),
			array(
				'key'   => 'plan',
				'done'  => $paid > 0,
				'label' => __( 'Create a paid plan', 'memzu-membership' ),
				'route' => 'plans',
			),
			array(
				'key'   => 'gateway',
				'done'  => (bool) Memzu_Payments::enabled_gateways(),
				'label' => __( 'Connect a payment method', 'memzu-membership' ),
				'route' => 'settings/payments',
			),
			array(
				'key'   => 'rules',
				'done'  => (bool) Memzu_Restrict::rules(),
				'label' => __( 'Protect your first content', 'memzu-membership' ),
				'route' => 'access',
			),
		);
	}

	/**
	 * Command palette search.
	 *
	 * @param WP_REST_Request $request Request.
	 * @return WP_REST_Response
	 */
	public static function search( $request ) {
		$q   = sanitize_text_field( (string) $request->get_param( 'q' ) );
		$out = array();
		if ( strlen( $q ) >= 2 ) {
			$users = get_users(
				array(
					'search'         => '*' . $q . '*',
					'search_columns' => array( 'user_login', 'user_email', 'display_name' ),
					'number'         => 6,
				)
			);
			foreach ( $users as $user ) {
				$out[] = array(
					'type'   => 'member',
					'id'     => $user->ID,
					'title'  => $user->display_name,
					'sub'    => $user->user_email,
					'avatar' => get_avatar_url( $user->ID, array( 'size' => 48 ) ),
				);
			}
			foreach ( Memzu_Plans::all() as $plan ) {
				if ( false !== stripos( $plan['name'], $q ) ) {
					$out[] = array(
						'type'  => 'plan',
						'id'    => $plan['id'],
						'title' => $plan['name'],
						'sub'   => $plan['price_label'],
						'color' => $plan['color'],
					);
				}
			}
			$payments = Memzu_Payments::query(
				array(
					'search'   => $q,
					'per_page' => 4,
				)
			);
			foreach ( $payments['items'] as $payment ) {
				$out[] = array(
					'type'  => 'payment',
					'id'    => $payment['id'],
					'title' => $payment['invoice'] . ' · ' . $payment['amount_label'],
					'sub'   => $payment['user'] ? $payment['user']['name'] : '',
				);
			}
		}
		return rest_ensure_response( $out );
	}

	/**
	 * Activity feed.
	 *
	 * @param WP_REST_Request $request Request.
	 * @return WP_REST_Response
	 */
	public static function activity( $request ) {
		return rest_ensure_response(
			Memzu_Activity::query(
				array(
					'page'     => $request->get_param( 'page' ),
					'per_page' => $request->get_param( 'per_page' ) ? $request->get_param( 'per_page' ) : 30,
					'type'     => $request->get_param( 'type' ),
					'user_id'  => $request->get_param( 'user_id' ),
				)
			)
		);
	}

	/**
	 * Action center items.
	 *
	 * @return array
	 */
	private static function queue_items() {
		$items = array();

		$waiting = get_users(
			array(
				'meta_key'   => Memzu_Users::STATUS_META, // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_meta_key -- Small admin query.
				'meta_value' => array( 'pending', 'unverified' ), // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_meta_value -- Small admin query.
				'number'     => 100,
				'orderby'    => 'registered',
				'order'      => 'DESC',
			)
		);
		foreach ( $waiting as $user ) {
			$status  = Memzu_Users::status( $user->ID );
			$items[] = array(
				'key'    => 'user-' . $user->ID,
				'kind'   => 'pending' === $status ? 'approval' : 'unverified',
				'id'     => $user->ID,
				'title'  => $user->display_name,
				'sub'    => $user->user_email,
				'avatar' => get_avatar_url( $user->ID, array( 'size' => 96 ) ),
				'date'   => mysql_to_rfc3339( $user->user_registered ) . 'Z',
				'fields' => self::member_fields( $user->ID, 4 ),
			);
		}

		$deletes = get_users(
			array(
				'meta_key' => 'memzu_delete_requested', // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_meta_key -- Small admin query.
				'number'   => 100,
			)
		);
		foreach ( $deletes as $user ) {
			$items[] = array(
				'key'    => 'delete-' . $user->ID,
				'kind'   => 'deletion',
				'id'     => $user->ID,
				'title'  => $user->display_name,
				'sub'    => $user->user_email,
				'avatar' => get_avatar_url( $user->ID, array( 'size' => 96 ) ),
				'date'   => mysql_to_rfc3339( (string) get_user_meta( $user->ID, 'memzu_delete_requested', true ) ) . 'Z',
			);
		}

		/**
		 * Things waiting for the admin in the Action Center; add-ons add their own kinds.
		 *
		 * @param array $items Items: key, kind, id, title, sub, avatar, date.
		 */
		$items = (array) apply_filters( 'memzu_queue_items', $items );
		usort(
			$items,
			static function ( $a, $b ) {
				return strcmp( $b['date'], $a['date'] );
			}
		);
		return $items;
	}

	/**
	 * Action center.
	 *
	 * @return WP_REST_Response
	 */
	public static function queue() {
		return rest_ensure_response( self::queue_items() );
	}

	/* ------------------------------------------------------------------
	 * Members
	 * ------------------------------------------------------------------ */

	/**
	 * Members list.
	 *
	 * @param WP_REST_Request $request Request.
	 * @return WP_REST_Response|WP_Error
	 */
	public static function members( $request ) {
		if ( ! current_user_can( 'list_users' ) ) {
			return new WP_Error( 'memzu_forbidden', __( 'You are not allowed to see members.', 'memzu-membership' ), array( 'status' => 403 ) );
		}
		$per_page = min( 100, max( 1, absint( $request->get_param( 'per_page' ) ? $request->get_param( 'per_page' ) : 20 ) ) );
		$page     = max( 1, absint( $request->get_param( 'page' ) ) );
		$args     = array(
			'number'  => $per_page,
			'paged'   => $page,
			'orderby' => 'registered',
			'order'   => 'DESC',
		);
		$sort     = sanitize_key( (string) $request->get_param( 'sort' ) );
		if ( 'name' === $sort ) {
			$args['orderby'] = 'display_name';
			$args['order']   = 'ASC';
		} elseif ( 'oldest' === $sort ) {
			$args['order'] = 'ASC';
		}

		$search = sanitize_text_field( (string) $request->get_param( 'search' ) );
		if ( '' !== $search ) {
			$args['search']         = '*' . $search . '*';
			$args['search_columns'] = array( 'user_login', 'user_email', 'display_name', 'user_nicename' );
		}
		$role = sanitize_key( (string) $request->get_param( 'role' ) );
		if ( $role ) {
			$args['role'] = $role;
		}
		$status = sanitize_key( (string) $request->get_param( 'status' ) );
		if ( $status ) {
			if ( 'approved' === $status ) {
				$args['meta_query'] = array( // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_meta_query -- Admin filter.
					'relation' => 'OR',
					array(
						'key'     => Memzu_Users::STATUS_META,
						'compare' => 'NOT EXISTS',
					),
					array(
						'key'   => Memzu_Users::STATUS_META,
						'value' => 'approved',
					),
				);
			} else {
				$args['meta_key']   = Memzu_Users::STATUS_META; // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_meta_key -- Admin filter.
				$args['meta_value'] = $status; // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_meta_value -- Admin filter.
			}
		}
		$plan = absint( $request->get_param( 'plan' ) );
		if ( $plan ) {
			global $wpdb;
			$table = memzu_table( 'memberships' );
			$live            = Memzu_Memberships::live_statuses();
			$in              = Memzu_Memberships::placeholders( $live );
			// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching, WordPress.DB.PreparedSQL.InterpolatedNotPrepared, WordPress.DB.PreparedSQLPlaceholders.ReplacementsWrongNumber, PluginCheck.Security.DirectDB.UnescapedDBParameter -- $in is a list of %s placeholders; every value goes through prepare().
			$ids             = $wpdb->get_col( $wpdb->prepare( "SELECT DISTINCT user_id FROM %i WHERE plan_id = %d AND (status IN ({$in}) OR (status = 'cancelled' AND expires_at > UTC_TIMESTAMP()))", array_merge( array( $table, $plan ), $live ) ) );
			$args['include'] = $ids ? array_map( 'absint', $ids ) : array( 0 );
		}

		$query = new WP_User_Query( $args );
		$items = array_map( array( 'Memzu_Users', 'summary' ), $query->get_results() );

		$counts = array( 'all' => (int) count_users()['total_users'] );
		foreach ( array_keys( Memzu_Users::statuses() ) as $s ) {
			if ( 'approved' === $s ) {
				continue;
			}
			$counts[ $s ] = (int) ( new WP_User_Query(
				array(
					'meta_key'    => Memzu_Users::STATUS_META, // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_meta_key -- Admin counts.
					'meta_value'  => $s, // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_meta_value -- Admin counts.
					'count_total' => true,
					'number'      => 1,
					'fields'      => 'ID',
				)
			) )->get_total();
		}
		$counts['approved'] = max( 0, $counts['all'] - array_sum( array_diff_key( $counts, array( 'all' => 1 ) ) ) );

		return rest_ensure_response(
			array(
				'items'  => $items,
				'total'  => (int) $query->get_total(),
				'pages'  => (int) ceil( $query->get_total() / $per_page ),
				'counts' => $counts,
			)
		);
	}

	/**
	 * Custom field values of a member (label/value pairs).
	 *
	 * @param int $user_id User.
	 * @param int $limit   Max items.
	 * @return array
	 */
	private static function member_fields( $user_id, $limit = 100 ) {
		$out = array();
		foreach ( Memzu_Fields::profile_fields() as $name => $field ) {
			$raw = in_array( $name, Memzu_Fields::user_columns(), true ) ? get_userdata( $user_id )->$name : get_user_meta( $user_id, Memzu_Fields::meta_key( $name ), true );
			if ( '' === $raw || array() === $raw || null === $raw ) {
				continue;
			}
			$value = Memzu_Fields::display( $field, $raw );
			$out[] = array(
				'label' => $field['label'],
				'value' => $value,
				'type'  => $field['type'],
				// A stored web address (for example an uploaded file) opens as a link.
				'link'  => is_string( $value ) && wp_http_validate_url( $value ) ? esc_url_raw( $value ) : '',
			);
			if ( count( $out ) >= $limit ) {
				break;
			}
		}
		return $out;
	}

	/**
	 * One member with everything.
	 *
	 * @param WP_REST_Request $request Request.
	 * @return WP_REST_Response|WP_Error
	 */
	public static function member( $request ) {
		$user = get_userdata( absint( $request['id'] ) );
		if ( ! $user ) {
			return new WP_Error( 'memzu_404', __( 'Member not found.', 'memzu-membership' ), array( 'status' => 404 ) );
		}
		if ( ! current_user_can( 'list_users' ) ) {
			return new WP_Error( 'memzu_forbidden', __( 'You are not allowed to see members.', 'memzu-membership' ), array( 'status' => 403 ) );
		}
		$summary  = Memzu_Users::summary( $user );
		$notes    = get_user_meta( $user->ID, 'memzu_notes', true );
		$form_id  = (int) get_user_meta( $user->ID, 'memzu_form', true );
		$form     = $form_id ? Memzu_Forms::get( $form_id, true ) : null;
		$summary += array(
			'first_name'  => $user->first_name,
			'last_name'   => $user->last_name,
			'bio'         => $user->description,
			'url'         => $user->user_url,
			'fields'      => self::member_fields( $user->ID ),
			'memberships' => Memzu_Memberships::for_user( $user->ID ),
			'payments'    => Memzu_Payments::query(
				array(
					'user_id'  => $user->ID,
					'per_page' => 50,
				)
			)['items'],
			'activity'    => Memzu_Activity::query(
				array(
					'user_id'  => $user->ID,
					'per_page' => 40,
				)
			)['items'],
			'notes'       => is_array( $notes ) ? $notes : array(),
			'form'        => $form ? $form['title'] : '',
			'logins'      => (int) get_user_meta( $user->ID, 'memzu_login_count', true ),
			'verified'    => (bool) get_user_meta( $user->ID, 'memzu_email_verified', true ),
			'edit_url'    => get_edit_user_link( $user->ID ),
			'deletion'    => (bool) get_user_meta( $user->ID, 'memzu_delete_requested', true ),
			'is_admin'    => user_can( $user, 'manage_options' ),
		);

		/**
		 * One member for the admin; add-ons add their own details.
		 *
		 * @param array   $summary Data.
		 * @param WP_User $user    Member.
		 */
		return rest_ensure_response( apply_filters( 'memzu_rest_member', $summary, $user ) );
	}

	/**
	 * Creates a member.
	 *
	 * @param WP_REST_Request $request Request.
	 * @return WP_REST_Response|WP_Error
	 */
	public static function member_create( $request ) {
		if ( ! current_user_can( 'create_users' ) ) {
			return new WP_Error( 'memzu_forbidden', __( 'You are not allowed to add members.', 'memzu-membership' ), array( 'status' => 403 ) );
		}
		$data  = self::body( $request );
		$email = isset( $data['email'] ) ? sanitize_email( $data['email'] ) : '';
		if ( ! is_email( $email ) ) {
			return new WP_Error( 'memzu_email', __( 'Please enter a valid email address.', 'memzu-membership' ), array( 'status' => 400 ) );
		}
		if ( email_exists( $email ) ) {
			return new WP_Error( 'memzu_email', __( 'A member with this email already exists.', 'memzu-membership' ), array( 'status' => 400 ) );
		}
		$first = isset( $data['first_name'] ) ? sanitize_text_field( $data['first_name'] ) : '';
		$last  = isset( $data['last_name'] ) ? sanitize_text_field( $data['last_name'] ) : '';
		$login = isset( $data['username'] ) && $data['username'] ? sanitize_user( $data['username'], true ) : Memzu_Registration::make_username( $email, array( 'first_name' => $first, 'last_name' => $last ) );
		if ( username_exists( $login ) ) {
			return new WP_Error( 'memzu_login', __( 'This username is taken.', 'memzu-membership' ), array( 'status' => 400 ) );
		}
		$role = self::assignable_role( isset( $data['role'] ) ? $data['role'] : 'subscriber' );

		$user_id = wp_insert_user(
			array(
				'user_login'   => $login,
				'user_email'   => $email,
				'user_pass'    => wp_generate_password( 24, true, true ),
				'first_name'   => $first,
				'last_name'    => $last,
				'display_name' => trim( $first . ' ' . $last ) ? trim( $first . ' ' . $last ) : $login,
				'role'         => $role,
			)
		);
		if ( is_wp_error( $user_id ) ) {
			return $user_id;
		}
		update_user_meta( $user_id, Memzu_Users::STATUS_META, 'approved' );

		$plan_id = isset( $data['plan'] ) ? absint( $data['plan'] ) : 0;
		if ( $plan_id && Memzu_Plans::get( $plan_id ) ) {
			Memzu_Memberships::create( $user_id, $plan_id, 'active', array( 'gateway' => 'manual' ) );
		}
		if ( ! empty( $data['notify'] ) ) {
			Memzu_Registration::send_set_password( $user_id );
		}
		Memzu_Activity::log( 'user.created', $user_id, __( 'Added by an admin', 'memzu-membership' ) );
		return rest_ensure_response( Memzu_Users::summary( get_userdata( $user_id ) ) );
	}

	/**
	 * Updates a member (status, role, note, profile basics).
	 *
	 * @param WP_REST_Request $request Request.
	 * @return WP_REST_Response|WP_Error
	 */
	public static function member_update( $request ) {
		$user = get_userdata( absint( $request['id'] ) );
		if ( ! $user ) {
			return new WP_Error( 'memzu_404', __( 'Member not found.', 'memzu-membership' ), array( 'status' => 404 ) );
		}
		$allowed = self::can_user( $user->ID );
		if ( is_wp_error( $allowed ) ) {
			return $allowed;
		}
		$data = self::body( $request );

		if ( isset( $data['status'] ) ) {
			if ( user_can( $user, 'manage_options' ) && 'approved' !== $data['status'] ) {
				return new WP_Error( 'memzu_admin', __( 'Administrators are always approved.', 'memzu-membership' ), array( 'status' => 400 ) );
			}
			Memzu_Users::set_status( $user->ID, sanitize_key( $data['status'] ), ! isset( $data['notify'] ) || ! empty( $data['notify'] ) );
			if ( 'approved' === $data['status'] ) {
				delete_user_meta( $user->ID, 'memzu_needs_admin' );
			}
		}
		if ( isset( $data['role'] ) && current_user_can( 'promote_user', $user->ID ) && $user->ID !== get_current_user_id() ) {
			$role = sanitize_key( $data['role'] );
			if ( ! function_exists( 'get_editable_roles' ) ) {
				require_once ABSPATH . 'wp-admin/includes/user.php';
			}
			if ( array_key_exists( $role, get_editable_roles() ) ) {
				$user->set_role( $role );
				Memzu_Memberships::sync_roles( $user->ID );
				Memzu_Activity::log( 'user.role', $user->ID, sprintf( /* translators: %s: role */ __( 'Role changed to %s', 'memzu-membership' ), $role ) );
			}
		}
		if ( ! empty( $data['note'] ) ) {
			$notes   = get_user_meta( $user->ID, 'memzu_notes', true );
			$notes   = is_array( $notes ) ? $notes : array();
			$me      = wp_get_current_user();
			$notes[] = array(
				'id'     => substr( md5( wp_rand() ), 0, 8 ),
				'text'   => sanitize_textarea_field( $data['note'] ),
				'author' => $me->display_name,
				'date'   => gmdate( 'c' ),
			);
			update_user_meta( $user->ID, 'memzu_notes', array_slice( $notes, -100 ) );
		}
		if ( ! empty( $data['delete_note'] ) ) {
			$notes = get_user_meta( $user->ID, 'memzu_notes', true );
			$notes = array_values(
				array_filter(
					is_array( $notes ) ? $notes : array(),
					static function ( $n ) use ( $data ) {
						return $n['id'] !== $data['delete_note'];
					}
				)
			);
			update_user_meta( $user->ID, 'memzu_notes', $notes );
		}
		if ( ! empty( $data['clear_deletion'] ) ) {
			delete_user_meta( $user->ID, 'memzu_delete_requested' );
		}
		if ( ! empty( $data['resend'] ) && 'unverified' === Memzu_Users::status( $user->ID ) ) {
			Memzu_Registration::send_verification( $user->ID );
		}
		if ( ! empty( $data['reset_password'] ) ) {
			$key = get_password_reset_key( $user );
			if ( ! is_wp_error( $key ) ) {
				Memzu_Emails::send( 'password_reset', $user->ID, array( 'reset_url' => Memzu_Login::reset_url( $user, $key ) ) );
			}
		}
		if ( ! empty( $data['logout'] ) ) {
			WP_Session_Tokens::get_instance( $user->ID )->destroy_all();
		}
		/**
		 * An admin changed a member; add-ons handle their own fields.
		 *
		 * @param WP_User $user Member.
		 * @param array   $data Submitted data.
		 */
		do_action( 'memzu_rest_member_update', $user, $data );
		if ( isset( $data['profile'] ) && is_array( $data['profile'] ) ) {
			$p      = $data['profile'];
			$update = array( 'ID' => $user->ID );
			foreach ( array( 'first_name', 'last_name', 'display_name' ) as $k ) {
				if ( isset( $p[ $k ] ) ) {
					$update[ $k ] = sanitize_text_field( $p[ $k ] );
				}
			}
			if ( isset( $p['email'] ) && is_email( $p['email'] ) ) {
				$owner = email_exists( $p['email'] );
				if ( $owner && (int) $owner !== $user->ID ) {
					return new WP_Error( 'memzu_email', __( 'Another account uses this email.', 'memzu-membership' ), array( 'status' => 400 ) );
				}
				$update['user_email'] = sanitize_email( $p['email'] );
			}
			wp_update_user( $update );
		}
		return self::member( $request );
	}

	/**
	 * Deletes a member.
	 *
	 * @param WP_REST_Request $request Request.
	 * @return WP_REST_Response|WP_Error
	 */
	public static function member_delete( $request ) {
		$id = absint( $request['id'] );
		if ( ! current_user_can( 'delete_user', $id ) || get_current_user_id() === $id || user_can( $id, 'manage_options' ) ) {
			return new WP_Error( 'memzu_forbidden', __( 'This member cannot be deleted here.', 'memzu-membership' ), array( 'status' => 403 ) );
		}
		if ( ! function_exists( 'wp_delete_user' ) ) {
			require_once ABSPATH . 'wp-admin/includes/user.php';
		}
		foreach ( Memzu_Memberships::for_user( $id ) as $m ) {
			if ( $m['auto_renew'] ) {
				Memzu_Memberships::cancel( $m['id'], true, false );
			}
		}
		wp_delete_user( $id, get_current_user_id() );
		return rest_ensure_response( array( 'deleted' => true ) );
	}

	/**
	 * Bulk actions.
	 *
	 * @param WP_REST_Request $request Request.
	 * @return WP_REST_Response
	 */
	public static function members_bulk( $request ) {
		$data   = self::body( $request );
		$ids    = memzu_int_list( isset( $data['ids'] ) ? $data['ids'] : array() );
		$action = isset( $data['action'] ) ? sanitize_key( $data['action'] ) : '';
		$done   = 0;
		if ( ! function_exists( 'wp_delete_user' ) ) {
			require_once ABSPATH . 'wp-admin/includes/user.php';
		}
		foreach ( $ids as $id ) {
			if ( get_current_user_id() === $id || user_can( $id, 'manage_options' ) || ! current_user_can( 'edit_user', $id ) ) {
				continue;
			}
			switch ( $action ) {
				case 'approve':
				case 'reject':
				case 'suspend':
					$map = array(
						'approve' => 'approved',
						'reject'  => 'rejected',
						'suspend' => 'suspended',
					);
					Memzu_Users::set_status( $id, $map[ $action ] );
					delete_user_meta( $id, 'memzu_needs_admin' );
					++$done;
					break;
				case 'delete':
					if ( current_user_can( 'delete_user', $id ) ) {
						wp_delete_user( $id, get_current_user_id() );
						++$done;
					}
					break;
				case 'plan':
					$plan_id = isset( $data['plan'] ) ? absint( $data['plan'] ) : 0;
					if ( Memzu_Plans::get( $plan_id ) ) {
						Memzu_Memberships::create( $id, $plan_id, 'active', array( 'gateway' => 'manual' ) );
						++$done;
					}
					break;
				case 'resend':
					if ( 'unverified' === Memzu_Users::status( $id ) ) {
						Memzu_Registration::send_verification( $id );
						++$done;
					}
					break;
			}
		}
		return rest_ensure_response( array( 'done' => $done ) );
	}

	/**
	 * CSV export.
	 *
	 * @param WP_REST_Request $request Request.
	 * @return WP_REST_Response|WP_Error
	 */
	public static function members_export( $request ) {
		if ( ! current_user_can( 'list_users' ) ) {
			return new WP_Error( 'memzu_forbidden', __( 'You are not allowed to see members.', 'memzu-membership' ), array( 'status' => 403 ) );
		}
		$fields = Memzu_Fields::profile_fields();
		$head   = array( 'ID', 'Username', 'Email', 'First name', 'Last name', 'Display name', 'Roles', 'Status', 'Plans', 'Registered' );
		foreach ( $fields as $field ) {
			$head[] = $field['label'];
		}
		$rows  = array( $head );
		$users = get_users(
			array(
				'number'  => 5000,
				'orderby' => 'ID',
			)
		);
		foreach ( $users as $user ) {
			$plans = array();
			foreach ( Memzu_Memberships::for_user( $user->ID ) as $m ) {
				if ( $m['has_access'] ) {
					$plans[] = $m['plan_name'];
				}
			}
			$row = array( $user->ID, $user->user_login, $user->user_email, $user->first_name, $user->last_name, $user->display_name, implode( '|', $user->roles ), Memzu_Users::status( $user->ID ), implode( '|', $plans ), $user->user_registered );
			foreach ( $fields as $name => $field ) {
				$raw   = in_array( $name, Memzu_Fields::user_columns(), true ) ? $user->$name : get_user_meta( $user->ID, Memzu_Fields::meta_key( $name ), true );
				$row[] = Memzu_Fields::display( $field, $raw );
			}
			$rows[] = $row;
		}
		return rest_ensure_response( array( 'rows' => $rows ) );
	}

	/**
	 * Grants a plan.
	 *
	 * @param WP_REST_Request $request Request.
	 * @return WP_REST_Response|WP_Error
	 */
	public static function member_grant( $request ) {
		$user_id = absint( $request['id'] );
		$allowed = self::can_user( $user_id );
		if ( is_wp_error( $allowed ) ) {
			return $allowed;
		}
		$data    = self::body( $request );
		$plan    = Memzu_Plans::get( isset( $data['plan'] ) ? absint( $data['plan'] ) : 0 );
		if ( ! $plan || ! get_userdata( $user_id ) ) {
			return new WP_Error( 'memzu_plan', __( 'Choose a plan.', 'memzu-membership' ), array( 'status' => 400 ) );
		}
		$expires = isset( $data['expires'] ) && preg_match( '/^\d{4}-\d{2}-\d{2}$/', (string) $data['expires'] ) ? $data['expires'] . ' 23:59:59' : false;
		if ( isset( $data['expires'] ) && 'never' === $data['expires'] ) {
			$expires = null;
		}
		Memzu_Memberships::create( $user_id, $plan['id'], 'active', array( 'gateway' => 'manual', 'expires_at' => $expires ) );
		$request->set_param( 'id', $user_id );
		return self::member( $request );
	}

	/**
	 * Membership actions.
	 *
	 * @param WP_REST_Request $request Request.
	 * @return WP_REST_Response|WP_Error
	 */
	public static function membership_action( $request ) {
		$m = Memzu_Memberships::get( absint( $request['id'] ) );
		if ( ! $m ) {
			return new WP_Error( 'memzu_404', __( 'Membership not found.', 'memzu-membership' ), array( 'status' => 404 ) );
		}
		$allowed = self::can_user( $m['user_id'] );
		if ( is_wp_error( $allowed ) ) {
			return $allowed;
		}
		$data   = self::body( $request );
		$action = isset( $data['action'] ) ? sanitize_key( $data['action'] ) : '';
		switch ( $action ) {
			case 'cancel':
				Memzu_Memberships::cancel( $m['id'], ! empty( $data['now'] ) );
				break;
			case 'expire':
				Memzu_Memberships::end( $m['id'], 'expired', ! empty( $data['notify'] ), __( 'Ended by an admin', 'memzu-membership' ) );
				break;
			case 'activate':
				Memzu_Memberships::activate( $m['id'], array( 'renew' => 'expired' === $m['status'] ) );
				break;
			case 'extend':
				$days = min( 3650, max( 1, absint( isset( $data['days'] ) ? $data['days'] : 30 ) ) );
				$base = $m['expires_raw'] && strtotime( $m['expires_raw'] . ' UTC' ) > time() ? strtotime( $m['expires_raw'] . ' UTC' ) : time();
				Memzu_Memberships::update(
					$m['id'],
					array(
						'expires_at' => gmdate( 'Y-m-d H:i:s', $base + $days * DAY_IN_SECONDS ),
						'status'     => in_array( $m['status'], array( 'expired', 'pending' ), true ) ? 'active' : $m['status'],
						'reminded'   => 0,
					)
				);
				Memzu_Memberships::sync_roles( $m['user_id'] );
				Memzu_Activity::log( 'membership.extended', $m['user_id'], sprintf( /* translators: 1: plan, 2: days */ __( '%1$s extended by %2$d days', 'memzu-membership' ), $m['plan_name'], $days ) );
				break;
			case 'expiry':
				$date = isset( $data['date'] ) ? sanitize_text_field( $data['date'] ) : '';
				Memzu_Memberships::update( $m['id'], array( 'expires_at' => preg_match( '/^\d{4}-\d{2}-\d{2}$/', $date ) ? $date . ' 23:59:59' : null ) );
				break;
			case 'delete':
				global $wpdb;
				// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching -- Custom table.
				$wpdb->delete( memzu_table( 'memberships' ), array( 'id' => $m['id'] ) );
				Memzu_Memberships::sync_roles( $m['user_id'] );
				break;
		}
		return rest_ensure_response( Memzu_Memberships::get( $m['id'] ) );
	}

	/* ------------------------------------------------------------------
	 * Plans
	 * ------------------------------------------------------------------ */

	/**
	 * Plans with member counts.
	 *
	 * @return WP_REST_Response
	 */
	public static function plans() {
		$counts = Memzu_Plans::member_counts();
		$plans  = array();
		foreach ( Memzu_Plans::all() as $plan ) {
			$plan['members'] = isset( $counts[ $plan['id'] ] ) ? $counts[ $plan['id'] ] : 0;
			$plan['url']     = memzu_page_url( 'checkout', array( 'plan' => $plan['slug'] ) );
			$plans[]         = $plan;
		}
		return rest_ensure_response( $plans );
	}

	/**
	 * Creates or updates a plan.
	 *
	 * @param WP_REST_Request $request Request.
	 * @return WP_REST_Response
	 */
	public static function plan_save( $request ) {
		$id = Memzu_Plans::save( self::body( $request ), absint( $request['id'] ) );
		return rest_ensure_response( Memzu_Plans::get( $id ) );
	}

	/**
	 * Reorders plans.
	 *
	 * @param WP_REST_Request $request Request.
	 * @return WP_REST_Response
	 */
	public static function plans_reorder( $request ) {
		$data = self::body( $request );
		Memzu_Plans::reorder( isset( $data['ids'] ) ? $data['ids'] : array() );
		return self::plans();
	}

	/**
	 * Deletes (or archives) a plan.
	 *
	 * @param WP_REST_Request $request Request.
	 * @return WP_REST_Response
	 */
	public static function plan_delete( $request ) {
		return rest_ensure_response( array( 'result' => Memzu_Plans::delete( absint( $request['id'] ) ) ) );
	}

	/* ------------------------------------------------------------------
	 * Payments
	 * ------------------------------------------------------------------ */

	/**
	 * Payments list.
	 *
	 * @param WP_REST_Request $request Request.
	 * @return WP_REST_Response
	 */
	public static function payments( $request ) {
		return rest_ensure_response(
			Memzu_Payments::query(
				array(
					'status'   => $request->get_param( 'status' ),
					'gateway'  => $request->get_param( 'gateway' ),
					'search'   => $request->get_param( 'search' ),
					'page'     => $request->get_param( 'page' ),
					'per_page' => $request->get_param( 'per_page' ),
				)
			)
		);
	}

	/**
	 * Payment actions.
	 *
	 * @param WP_REST_Request $request Request.
	 * @return WP_REST_Response|WP_Error
	 */
	public static function payment_action( $request ) {
		$id   = absint( $request['id'] );
		$row  = Memzu_Payments::row( $id );
		$data = self::body( $request );
		if ( ! $row ) {
			return new WP_Error( 'memzu_404', __( 'Payment not found.', 'memzu-membership' ), array( 'status' => 404 ) );
		}
		// Changing a payment changes its owner's membership: the same check as editing that member.
		$allowed = self::can_user( (int) $row['user_id'] );
		if ( is_wp_error( $allowed ) ) {
			return $allowed;
		}
		$action = isset( $data['action'] ) ? sanitize_key( $data['action'] ) : '';
		if ( 'paid' === $action ) {
			Memzu_Payments::complete( $id, isset( $data['txn'] ) ? sanitize_text_field( $data['txn'] ) : '' );
		} elseif ( 'refund' === $action ) {
			$result = Memzu_Payments::refund( $id, ! isset( $data['end_access'] ) || ! empty( $data['end_access'] ) );
			if ( is_wp_error( $result ) ) {
				return new WP_Error( $result->get_error_code(), $result->get_error_message(), array( 'status' => 400 ) );
			}
		} elseif ( 'cancel' === $action && 'pending' === $row['status'] ) {
			Memzu_Payments::update( $id, array( 'status' => 'cancelled' ) );
			if ( $row['membership_id'] ) {
				$m = Memzu_Memberships::get( (int) $row['membership_id'] );
				if ( $m && 'pending' === $m['status'] ) {
					Memzu_Memberships::end( $m['id'], 'expired', false );
				}
			}
		} elseif ( 'note' === $action ) {
			$meta         = json_decode( (string) $row['meta'], true );
			$meta         = is_array( $meta ) ? $meta : array();
			$meta['note'] = isset( $data['note'] ) ? sanitize_textarea_field( $data['note'] ) : '';
			Memzu_Payments::update( $id, array( 'meta' => wp_json_encode( $meta ) ) );
		}
		return rest_ensure_response( Memzu_Payments::format( Memzu_Payments::row( $id ) ) );
	}

	/* ------------------------------------------------------------------
	 * Forms
	 * ------------------------------------------------------------------ */

	/**
	 * Forms list.
	 *
	 * @return WP_REST_Response
	 */
	public static function forms() {
		Memzu_Forms::purge_fresh();
		$defaults = get_option( 'memzu_default_forms', array() );
		$items    = Memzu_Forms::all();
		foreach ( $items as $i => $item ) {
			$items[ $i ]['pages'] = Memzu_Placement::pages_for_form( $item['id'], $item['type'] );
			$items[ $i ]['pair']  = self::pair( $item['id'] );
			/** This filter is documented in includes/class-memzu-rest.php */
			$items[ $i ] = apply_filters( 'memzu_rest_form', $items[ $i ] );
		}
		return rest_ensure_response(
			array(
				'items'    => $items,
				'defaults' => $defaults,
			)
		);
	}

	/**
	 * One form.
	 *
	 * @param WP_REST_Request $request Request.
	 * @return WP_REST_Response|WP_Error
	 */
	public static function form( $request ) {
		$form = Memzu_Forms::get( absint( $request['id'] ), true );
		if ( ! $form ) {
			return new WP_Error( 'memzu_404', __( 'Form not found.', 'memzu-membership' ), array( 'status' => 404 ) );
		}
		$form['pair']   = self::pair( $form['id'] );
		$form['status'] = Memzu_Forms::status( $form['id'] );
		/**
		 * One form for the builder; add-ons add their own data.
		 *
		 * @param array $form Form.
		 */
		return rest_ensure_response( apply_filters( 'memzu_rest_form', $form ) );
	}

	/**
	 * The matching form made from the same template set.
	 *
	 * @param int $id Form.
	 * @return array|null { id, title, type }
	 */
	private static function pair( $id ) {
		$pair = absint( get_post_meta( $id, '_memzu_pair', true ) );
		$post = $pair ? get_post( $pair ) : null;
		if ( ! $post || Memzu_Forms::POST_TYPE !== $post->post_type || ! in_array( $post->post_status, array( 'publish', 'draft' ), true ) ) {
			return null;
		}
		$form = Memzu_Forms::get( $pair, true );
		return array(
			'id'    => $pair,
			'title' => $post->post_title,
			'type'  => $form['schema']['type'],
		);
	}

	/**
	 * Creates a form from a starter.
	 *
	 * @param WP_REST_Request $request Request.
	 * @return WP_REST_Response
	 */
	public static function form_create( $request ) {
		$data    = self::body( $request );
		/**
		 * Ready-made starting points for a new form: key => array( title, schema callback ).
		 *
		 * @param array $starters Starters.
		 */
		$starters = (array) apply_filters(
			'memzu_form_starters',
			array(
				'login'    => array( __( 'Login form', 'memzu-membership' ), array( 'Memzu_Forms', 'starter' ) ),
				'register' => array( __( 'Registration form', 'memzu-membership' ), array( 'Memzu_Forms', 'starter' ) ),
				'blank'    => array( __( 'Registration form', 'memzu-membership' ), array( 'Memzu_Forms', 'starter' ) ),
			)
		);
		$starter  = isset( $data['starter'] ) && isset( $starters[ $data['starter'] ] ) ? $data['starter'] : 'register';
		$title    = isset( $data['title'] ) && $data['title'] ? sanitize_text_field( $data['title'] ) : $starters[ $starter ][0];
		$schema   = call_user_func( $starters[ $starter ][1], $starter );
		// Not saved yet: it only becomes a real form when someone saves it in the builder.
		$id       = Memzu_Forms::create( $title, $schema, 'fresh' );
		return rest_ensure_response( Memzu_Forms::get( $id, true ) );
	}

	/**
	 * Saves a form.
	 *
	 * @param WP_REST_Request $request Request.
	 * @return WP_REST_Response|WP_Error
	 */
	public static function form_save( $request ) {
		$data = self::body( $request );
		$id   = absint( $request['id'] );
		if ( ! Memzu_Forms::update( $id, isset( $data['title'] ) ? $data['title'] : '', isset( $data['schema'] ) ? $data['schema'] : array() ) ) {
			return new WP_Error( 'memzu_404', __( 'Form not found.', 'memzu-membership' ), array( 'status' => 404 ) );
		}
		$was_fresh = 'fresh' === Memzu_Forms::status( $id );
		Memzu_Forms::set_status( $id, isset( $data['status'] ) && 'draft' === $data['status'] ? 'draft' : 'publish' );
		// Its twin from the same template is kept too, as a draft, so the set stays together.
		$pair = absint( get_post_meta( $id, '_memzu_pair', true ) );
		if ( $was_fresh && $pair && 'fresh' === Memzu_Forms::status( $pair ) ) {
			Memzu_Forms::set_status( $pair, 'draft' );
		}
		update_option( 'memzu_form_customized', 1, false );
		if ( ! empty( $data['make_default'] ) ) {
			$form     = Memzu_Forms::get( $id, true );
			$defaults = get_option( 'memzu_default_forms', array() );
			$defaults[ $form['schema']['type'] ] = $id;
			update_option( 'memzu_default_forms', $defaults, false );
		}
		return self::form( $request );
	}

	/**
	 * Deletes a form (default forms are kept).
	 *
	 * @param WP_REST_Request $request Request.
	 * @return WP_REST_Response|WP_Error
	 */
	public static function form_delete( $request ) {
		$id       = absint( $request['id'] );
		$defaults = array_map( 'absint', (array) get_option( 'memzu_default_forms', array() ) );
		if ( in_array( $id, $defaults, true ) ) {
			return new WP_Error( 'memzu_default', __( 'Make another form the default before deleting this one.', 'memzu-membership' ), array( 'status' => 400 ) );
		}
		$post = get_post( $id );
		if ( $post && Memzu_Forms::POST_TYPE === $post->post_type ) {
			// Discarding a form that was never saved also discards its unsaved twin from the same template.
			$pair = absint( get_post_meta( $id, '_memzu_pair', true ) );
			if ( 'fresh' === Memzu_Forms::status( $id ) && $pair && 'fresh' === Memzu_Forms::status( $pair ) ) {
				wp_delete_post( $pair, true );
			}
			wp_delete_post( $id, true );
		}
		return rest_ensure_response( array( 'deleted' => true ) );
	}

	/**
	 * Publishes a form or keeps it as a draft.
	 *
	 * @param WP_REST_Request $request Request.
	 * @return WP_REST_Response|WP_Error
	 */
	public static function form_status( $request ) {
		$id = absint( $request['id'] );
		if ( ! Memzu_Forms::status( $id ) ) {
			return new WP_Error( 'memzu_404', __( 'Form not found.', 'memzu-membership' ), array( 'status' => 404 ) );
		}
		$data = self::body( $request );
		Memzu_Forms::set_status( $id, isset( $data['status'] ) && 'draft' === $data['status'] ? 'draft' : 'publish' );
		return rest_ensure_response( array( 'status' => Memzu_Forms::status( $id ) ) );
	}

	/**
	 * Duplicates a form.
	 *
	 * @param WP_REST_Request $request Request.
	 * @return WP_REST_Response|WP_Error
	 */
	public static function form_duplicate( $request ) {
		$form = Memzu_Forms::get( absint( $request['id'] ), true );
		if ( ! $form ) {
			return new WP_Error( 'memzu_404', __( 'Form not found.', 'memzu-membership' ), array( 'status' => 404 ) );
		}
		/* translators: %s: form title */
		$id = Memzu_Forms::create( sprintf( __( '%s (copy)', 'memzu-membership' ), $form['title'] ), $form['schema'] );
		return rest_ensure_response( Memzu_Forms::get( $id, true ) );
	}

	/**
	 * Template library.
	 *
	 * @return WP_REST_Response
	 */
	public static function templates() {
		return rest_ensure_response( Memzu_Templates::all() );
	}

	/**
	 * Creates forms from a template set (both, or only one type).
	 *
	 * @param WP_REST_Request $request Request.
	 * @return WP_REST_Response|WP_Error
	 */
	public static function template_use( $request ) {
		$data = self::body( $request );
		$only = isset( $data['only'] ) && in_array( $data['only'], array( 'login', 'register' ), true ) ? $data['only'] : '';
		$ids  = Memzu_Templates::use_set( sanitize_key( $request['tpl'] ), $only );
		if ( is_wp_error( $ids ) ) {
			return new WP_Error( $ids->get_error_code(), $ids->get_error_message(), array( 'status' => 404 ) );
		}
		$out = array();
		foreach ( $ids as $type => $id ) {
			$out[ $type ] = Memzu_Forms::get( $id, true );
		}
		return rest_ensure_response( $out );
	}

	/**
	 * Pages and the forms they hold.
	 *
	 * @return WP_REST_Response
	 */
	public static function placement() {
		return rest_ensure_response( Memzu_Placement::overview() );
	}

	/**
	 * Resolves "page" from a request: an id, or "new" + title.
	 *
	 * @param array  $data    Body.
	 * @param string $type    login|register.
	 * @param int    $form_id Form.
	 * @return int|WP_Error
	 */
	private static function target_page( $data, $type, $form_id ) {
		if ( isset( $data['page'] ) && 'new' === $data['page'] ) {
			$titles = Memzu_Placement::titles();
			$title  = isset( $data['title'] ) && trim( (string) $data['title'] ) ? $data['title'] : $titles[ $type ];
			return Memzu_Placement::create_page( $title, $type, $form_id );
		}
		$page_id = isset( $data['page'] ) ? absint( $data['page'] ) : 0;
		$page    = $page_id ? get_post( $page_id ) : null;
		if ( ! $page || 'page' !== $page->post_type ) {
			return new WP_Error( 'memzu_page', __( 'Choose a page.', 'memzu-membership' ), array( 'status' => 400 ) );
		}
		$placed = Memzu_Placement::place( $page_id, $type, $form_id );
		return is_wp_error( $placed ) ? $placed : $page_id;
	}

	/**
	 * Sets the login or registration page and its form.
	 *
	 * @param WP_REST_Request $request Request.
	 * @return WP_REST_Response|WP_Error
	 */
	public static function placement_save( $request ) {
		$data    = self::body( $request );
		$type    = Memzu_Placement::key( isset( $data['type'] ) ? (string) $data['type'] : '' );
		$form_id = 0;
		if ( Memzu_Placement::is_form( $type ) ) {
			$form = Memzu_Forms::get( isset( $data['form'] ) ? absint( $data['form'] ) : 0, true );
			if ( ! $form || $form['schema']['type'] !== $type ) {
				return new WP_Error( 'memzu_form', __( 'Choose a form of the right type.', 'memzu-membership' ), array( 'status' => 400 ) );
			}
			$form_id = $form['id'];
			Memzu_Forms::set_status( $form_id, 'publish' );
			// Optional: how the form shows on its page (inside the theme, or as the whole page).
			$look = isset( $data['look'] ) ? (string) $data['look'] : '';
			if ( 'theme' === $look || 'page' === $look ) {
				$schema = $form['schema'];
				$schema['style']['page_mode'] = 'theme' === $look ? 'theme' : Memzu_Forms::full_page_mode( $schema['style'] );
				Memzu_Forms::update( $form_id, $form['title'], $schema );
			}
		}
		$page_id = self::target_page( $data, $type, $form_id );
		if ( is_wp_error( $page_id ) ) {
			return new WP_Error( $page_id->get_error_code(), $page_id->get_error_message(), array( 'status' => 400 ) );
		}
		Memzu_Placement::assign( $type, $page_id, $form_id );
		update_option( 'memzu_flush_rewrites', 1, false );
		return self::placement();
	}

	/**
	 * Adds a form to any page (optionally making it the login / registration page).
	 *
	 * @param WP_REST_Request $request Request.
	 * @return WP_REST_Response|WP_Error
	 */
	public static function form_place( $request ) {
		$form = Memzu_Forms::get( absint( $request['id'] ), true );
		if ( ! $form ) {
			return new WP_Error( 'memzu_404', __( 'Form not found.', 'memzu-membership' ), array( 'status' => 404 ) );
		}
		$data    = self::body( $request );
		$type    = $form['schema']['type'];
		Memzu_Forms::set_status( $form['id'], 'publish' );
		$page_id = self::target_page( $data, $type, $form['id'] );
		if ( is_wp_error( $page_id ) ) {
			return new WP_Error( $page_id->get_error_code(), $page_id->get_error_message(), array( 'status' => 400 ) );
		}
		if ( ! empty( $data['assign'] ) ) {
			Memzu_Placement::assign( $type, $page_id, $form['id'] );
		}
		return rest_ensure_response(
			array(
				'page' => $page_id,
				'url'  => get_permalink( $page_id ),
				'edit' => get_edit_post_link( $page_id, 'raw' ),
			)
		);
	}

	/* ------------------------------------------------------------------
	 * Access rules
	 * ------------------------------------------------------------------ */

	/**
	 * Rules + lookup data.
	 *
	 * @return WP_REST_Response
	 */
	public static function rules() {
		$types = array();
		foreach ( get_post_types( array( 'public' => true ), 'objects' ) as $type ) {
			if ( 'attachment' === $type->name ) {
				continue;
			}
			$types[] = array(
				'value' => $type->name,
				'label' => $type->labels->name,
			);
		}
		$taxes = array();
		foreach ( get_taxonomies( array( 'public' => true ), 'objects' ) as $tax ) {
			if ( 'post_format' === $tax->name ) {
				continue;
			}
			$terms   = get_terms(
				array(
					'taxonomy'   => $tax->name,
					'hide_empty' => false,
					'number'     => 300,
				)
			);
			$taxes[] = array(
				'value' => $tax->name,
				'label' => $tax->labels->name,
				'terms' => is_wp_error( $terms ) ? array() : array_map(
					static function ( $t ) {
						return array(
							'value' => $t->term_id,
							'label' => $t->name,
						);
					},
					$terms
				),
			);
		}

		$protected = array();
		$posts     = get_posts(
			array(
				'post_type'      => 'any',
				'posts_per_page' => 50,
				'meta_key'       => Memzu_Restrict::META, // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_meta_key -- Admin overview.
			)
		);
		foreach ( $posts as $post ) {
			$s = Memzu_Restrict::post_settings( $post->ID );
			if ( in_array( $s['mode'], array( 'inherit', 'everyone' ), true ) ) {
				continue;
			}
			/**
			 * One protected post in the admin overview.
			 *
			 * @param array $item     Item.
			 * @param array $settings Post access settings.
			 */
			$protected[] = apply_filters( 'memzu_rest_protected_item', array(
				'id'    => $post->ID,
				'title' => get_the_title( $post ),
				'type'  => $post->post_type,
				'mode'  => $s['mode'],
				'plans' => $s['plans'],
				'edit'  => get_edit_post_link( $post->ID, 'raw' ),
				'view'  => get_permalink( $post ),
			), $s );
		}

		return rest_ensure_response(
			array(
				'rules'      => Memzu_Restrict::rules(),
				'post_types' => $types,
				'taxonomies' => $taxes,
				'protected'  => $protected,
			)
		);
	}

	/**
	 * Saves rules.
	 *
	 * @param WP_REST_Request $request Request.
	 * @return WP_REST_Response
	 */
	public static function rules_save( $request ) {
		$data = self::body( $request );
		Memzu_Restrict::save_rules( isset( $data['rules'] ) ? $data['rules'] : array() );
		return self::rules();
	}

	/* ------------------------------------------------------------------
	 * Settings
	 * ------------------------------------------------------------------ */

	/**
	 * Settings + lookups.
	 *
	 * @return WP_REST_Response
	 */
	public static function settings() {
		$pages = array();
		foreach ( get_pages( array( 'number' => 500 ) ) as $page ) {
			$pages[] = array(
				'value' => $page->ID,
				'label' => $page->post_title ? $page->post_title : '#' . $page->ID,
			);
		}
		$page_links = array();
		foreach ( (array) memzu_get( 'general.pages', array() ) as $key => $id ) {
			$page_links[ $key ] = $id ? get_permalink( $id ) : '';
		}
		/**
		 * Settings screen data; add-ons add their own lookups.
		 *
		 * @param array $data Data.
		 */
		return rest_ensure_response(
			apply_filters(
				'memzu_rest_settings',
				array(
				'settings'   => Memzu_Settings::for_screen(),
				'pages'      => $pages,
				'page_links' => $page_links,
				'roles'      => self::roles(),
				'currencies' => memzu_currencies(),
				'paypal_currencies' => Memzu_Gateway_Paypal::currencies(),
				)
			)
		);
	}

	/**
	 * Tests the saved payment keys with a harmless read-only call.
	 *
	 * @param WP_REST_Request $request Request.
	 * @return WP_REST_Response|WP_Error
	 */
	public static function gateway_check( $request ) {
		/**
		 * Connection checks per gateway: id => callable returning true or WP_Error.
		 *
		 * @param array $checks Checks.
		 */
		$checks = (array) apply_filters( 'memzu_gateway_checks', array( 'paypal' => array( 'Memzu_Gateway_Paypal', 'check' ) ) );
		if ( ! isset( $checks[ $request['gw'] ] ) ) {
			return new WP_Error( 'memzu_gateway', __( 'Unknown payment method.', 'memzu-membership' ), array( 'status' => 404 ) );
		}
		$result = call_user_func( $checks[ $request['gw'] ] );
		if ( is_wp_error( $result ) ) {
			return new WP_Error( 'memzu_gateway', $result->get_error_message(), array( 'status' => 400 ) );
		}
		return rest_ensure_response( array( 'ok' => true ) );
	}

	/**
	 * Roles list.
	 *
	 * @return array
	 */
	public static function roles() {
		$out = array();
		foreach ( wp_roles()->get_names() as $key => $name ) {
			$out[] = array(
				'value' => $key,
				'label' => translate_user_role( $name ),
				'safe'  => Memzu_Registration::safe_role( $key ) === $key,
			);
		}
		return $out;
	}

	/**
	 * Saves settings.
	 *
	 * @param WP_REST_Request $request Request.
	 * @return WP_REST_Response
	 */
	public static function settings_save( $request ) {
		$data     = self::body( $request );
		$settings = isset( $data['settings'] ) && is_array( $data['settings'] ) ? $data['settings'] : array();
		// Member pages are managed on the Pages screen; never overwrite them with a stale copy.
		$settings['general']['pages'] = (array) memzu_get( 'general.pages', array() );
		Memzu_Settings::save( $settings );
		return self::settings();
	}

	/**
	 * Recreates missing pages.
	 *
	 * @return WP_REST_Response
	 */
	public static function pages_create( $request ) {
		Memzu_Install::create_pages();
		update_option( 'memzu_flush_rewrites', 1, false );
		$data = self::body( $request );
		if ( ! empty( $data['placement'] ) ) {
			return self::placement();
		}
		return self::settings();
	}

	/* ------------------------------------------------------------------
	 * Emails
	 * ------------------------------------------------------------------ */

	/**
	 * Templates.
	 *
	 * @return WP_REST_Response
	 */
	public static function emails() {
		$out = array();
		foreach ( Memzu_Emails::catalog() as $key => $meta ) {
			$tpl   = Memzu_Emails::template( $key );
			$out[] = array(
				'key'             => $key,
				'label'           => $meta['label'],
				'desc'            => $meta['desc'],
				'group'           => $meta['group'],
				'to'              => $meta['to'],
				'enabled'         => $tpl['enabled'],
				'subject'         => $tpl['subject'],
				'body'            => $tpl['body'],
				'default_subject' => $meta['subject'],
				'default_body'    => $meta['body'],
			);
		}
		return rest_ensure_response(
			array(
				'templates' => $out,
				'variables' => Memzu_Emails::variables(),
			)
		);
	}

	/**
	 * Renders a preview.
	 *
	 * @param WP_REST_Request $request Request.
	 * @return WP_REST_Response
	 */
	public static function email_preview( $request ) {
		$data = self::body( $request );
		return rest_ensure_response(
			array(
				'html' => Memzu_Emails::preview(
					isset( $data['subject'] ) ? sanitize_text_field( $data['subject'] ) : '',
					isset( $data['body'] ) ? wp_kses_post( $data['body'] ) : ''
				),
			)
		);
	}

	/**
	 * Sends a test email to the current admin.
	 *
	 * @param WP_REST_Request $request Request.
	 * @return WP_REST_Response
	 */
	public static function email_test( $request ) {
		$data    = self::body( $request );
		$me      = wp_get_current_user();
		$subject = isset( $data['subject'] ) ? sanitize_text_field( $data['subject'] ) : '';
		$html    = Memzu_Emails::preview( $subject, isset( $data['body'] ) ? wp_kses_post( $data['body'] ) : '' );
		$vars    = Memzu_Emails::user_vars( $me->ID );
		$sent    = wp_mail( $me->user_email, '[Test] ' . wp_strip_all_tags( Memzu_Emails::replace( $subject, $vars, false ) ), $html, array( 'Content-Type: text/html; charset=UTF-8' ) );
		return rest_ensure_response(
			array(
				'sent' => (bool) $sent,
				'to'   => $me->user_email,
			)
		);
	}
}
