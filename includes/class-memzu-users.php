<?php
/**
 * Member status, avatars, admin access and helpers.
 *
 * @package Memzu
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Users.
 */
class Memzu_Users {

	const STATUS_META = 'memzu_status';

	/**
	 * Hooks.
	 */
	public static function init() {
		add_filter( 'authenticate', array( __CLASS__, 'block_unapproved' ), 99, 1 );
		add_action( 'wp_login', array( __CLASS__, 'track_login' ), 10, 2 );
		add_filter( 'pre_get_avatar_data', array( __CLASS__, 'avatar' ), 10, 2 );
		add_filter( 'show_admin_bar', array( __CLASS__, 'admin_bar' ) );
		add_action( 'admin_init', array( __CLASS__, 'block_admin' ), 1 );
		add_action( 'delete_user', array( __CLASS__, 'cleanup' ) );
		add_action( 'user_register', array( __CLASS__, 'default_status' ), 5 );
	}

	/**
	 * Every status.
	 *
	 * @return array
	 */
	public static function statuses() {
		return array(
			'approved'   => __( 'Approved', 'memzu-membership' ),
			'pending'    => __( 'Awaiting approval', 'memzu-membership' ),
			'unverified' => __( 'Email not confirmed', 'memzu-membership' ),
			'rejected'   => __( 'Rejected', 'memzu-membership' ),
			'suspended'  => __( 'Suspended', 'memzu-membership' ),
		);
	}

	/**
	 * Status of a user (users created outside Memzu are approved).
	 *
	 * @param int $user_id User.
	 * @return string
	 */
	public static function status( $user_id ) {
		$status = get_user_meta( $user_id, self::STATUS_META, true );
		return $status && isset( self::statuses()[ $status ] ) ? $status : 'approved';
	}

	/**
	 * Label for a status.
	 *
	 * @param string $status Status.
	 * @return string
	 */
	public static function status_label( $status ) {
		$all = self::statuses();
		return isset( $all[ $status ] ) ? $all[ $status ] : $status;
	}

	/**
	 * Users created by other means start approved.
	 *
	 * @param int $user_id User.
	 */
	public static function default_status( $user_id ) {
		if ( ! get_user_meta( $user_id, self::STATUS_META, true ) ) {
			update_user_meta( $user_id, self::STATUS_META, 'approved' );
		}
	}

	/**
	 * Changes a user's status and sends the matching email.
	 *
	 * @param int    $user_id User.
	 * @param string $status  New status.
	 * @param bool   $notify  Send email.
	 * @return bool
	 */
	public static function set_status( $user_id, $status, $notify = true ) {
		if ( ! isset( self::statuses()[ $status ] ) || ! get_userdata( $user_id ) ) {
			return false;
		}
		$old = self::status( $user_id );
		update_user_meta( $user_id, self::STATUS_META, $status );
		delete_transient( 'memzu_queue_count' );

		if ( $old === $status ) {
			return true;
		}

		if ( 'approved' === $status ) {
			delete_user_meta( $user_id, 'memzu_verify_token' );
			Memzu_Memberships::activate_pending_free( $user_id );
			if ( $notify ) {
				Memzu_Emails::send( 'pending' === $old ? 'account_approved' : 'welcome', $user_id );
			}
		} elseif ( 'rejected' === $status && $notify ) {
			Memzu_Emails::send( 'account_rejected', $user_id );
		}

		if ( in_array( $status, array( 'rejected', 'suspended' ), true ) ) {
			WP_Session_Tokens::get_instance( $user_id )->destroy_all();
		}

		Memzu_Activity::log(
			'user.status',
			$user_id,
			/* translators: 1: old status, 2: new status */
			sprintf( __( 'Status changed from %1$s to %2$s', 'memzu-membership' ), self::status_label( $old ), self::status_label( $status ) )
		);

		do_action( 'memzu_user_status_changed', $user_id, $status, $old );
		return true;
	}

	/**
	 * Stops members who are not approved from logging in (any login form).
	 *
	 * @param WP_User|WP_Error|null $user Result so far.
	 * @return WP_User|WP_Error|null
	 */
	public static function block_unapproved( $user ) {
		if ( ! $user instanceof WP_User ) {
			return $user;
		}
		$status = self::status( $user->ID );
		if ( 'approved' === $status || user_can( $user, 'manage_options' ) ) {
			return $user;
		}
		$messages = array(
			'pending'    => __( 'Your account is waiting for approval. We will email you as soon as it is ready.', 'memzu-membership' ),
			'unverified' => __( 'Please confirm your email address first. Check your inbox for the link we sent.', 'memzu-membership' ),
			'rejected'   => __( 'This account was not approved.', 'memzu-membership' ),
			'suspended'  => __( 'This account is suspended. Please contact us.', 'memzu-membership' ),
		);
		return new WP_Error( 'memzu_' . $status, $messages[ $status ] );
	}

	/**
	 * Remembers the last login time.
	 *
	 * @param string  $login Login.
	 * @param WP_User $user  User.
	 */
	public static function track_login( $login, $user ) {
		update_user_meta( $user->ID, 'memzu_last_login', memzu_now() );
		$count = (int) get_user_meta( $user->ID, 'memzu_login_count', true );
		update_user_meta( $user->ID, 'memzu_login_count', $count + 1 );
	}

	/**
	 * Uses the uploaded profile photo as avatar.
	 *
	 * @param array $args        Avatar args.
	 * @param mixed $id_or_email User reference.
	 * @return array
	 */
	public static function avatar( $args, $id_or_email ) {
		$user_id = 0;
		if ( is_numeric( $id_or_email ) ) {
			$user_id = (int) $id_or_email;
		} elseif ( $id_or_email instanceof WP_User ) {
			$user_id = $id_or_email->ID;
		} elseif ( $id_or_email instanceof WP_Post ) {
			$user_id = (int) $id_or_email->post_author;
		} elseif ( $id_or_email instanceof WP_Comment ) {
			$user_id = (int) $id_or_email->user_id;
		} elseif ( is_string( $id_or_email ) && is_email( $id_or_email ) ) {
			$user    = get_user_by( 'email', $id_or_email );
			$user_id = $user ? $user->ID : 0;
		}
		if ( ! $user_id ) {
			return $args;
		}
		$attachment = (int) get_user_meta( $user_id, 'memzu_avatar', true );
		if ( ! $attachment ) {
			return $args;
		}
		$size = isset( $args['size'] ) ? (int) $args['size'] : 96;
		$src  = wp_get_attachment_image_src( $attachment, $size > 150 ? 'medium' : 'thumbnail' );
		if ( $src ) {
			$args['url']          = $src[0];
			$args['found_avatar'] = true;
		}
		return $args;
	}

	/**
	 * Hides the toolbar for members without admin access.
	 *
	 * @param bool $show Show.
	 * @return bool
	 */
	public static function admin_bar( $show ) {
		if ( ! $show || ! is_user_logged_in() || ! memzu_get( 'login.hide_admin_bar', true ) ) {
			return $show;
		}
		return current_user_can( 'edit_posts' ) ? $show : false;
	}

	/**
	 * Sends selected roles away from wp-admin to their account page.
	 */
	public static function block_admin() {
		if ( ! memzu_get( 'login.block_admin' ) || wp_doing_ajax() || ! is_user_logged_in() || current_user_can( 'manage_options' ) ) {
			return;
		}
		if ( defined( 'DOING_CRON' ) && DOING_CRON ) {
			return;
		}
		$roles = (array) memzu_get( 'login.block_admin_roles', array() );
		$user  = wp_get_current_user();
		if ( array_intersect( $roles, (array) $user->roles ) && ! current_user_can( 'edit_posts' ) ) {
			global $pagenow;
			if ( 'admin-post.php' === $pagenow || 'async-upload.php' === $pagenow ) {
				return;
			}
			wp_safe_redirect( memzu_page_url( 'account' ) );
			exit;
		}
	}

	/**
	 * Removes memberships, payments stay for accounting but are detached.
	 *
	 * @param int $user_id User.
	 */
	public static function cleanup( $user_id ) {
		global $wpdb;
		// phpcs:disable WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching -- Custom tables.
		$wpdb->delete( memzu_table( 'memberships' ), array( 'user_id' => absint( $user_id ) ) );
		$wpdb->delete( memzu_table( 'activity' ), array( 'user_id' => absint( $user_id ) ) );
		// phpcs:enable
		$avatar = (int) get_user_meta( $user_id, 'memzu_avatar', true );
		if ( $avatar ) {
			wp_delete_attachment( $avatar, true );
		}
	}

	/**
	 * Compact member summary for the admin app.
	 *
	 * @param WP_User $user User.
	 * @return array
	 */
	public static function summary( $user ) {
		$memberships = Memzu_Memberships::for_user( $user->ID );
		$last        = get_user_meta( $user->ID, 'memzu_last_login', true );
		$active      = array_values(
			array_filter(
				$memberships,
				static function ( $m ) {
					return $m['has_access'];
				}
			)
		);
		return array(
			'id'          => $user->ID,
			'name'        => $user->display_name,
			'email'       => $user->user_email,
			'login'       => $user->user_login,
			'avatar'      => get_avatar_url( $user->ID, array( 'size' => 96 ) ),
			'roles'       => array_values( (array) $user->roles ),
			'status'      => self::status( $user->ID ),
			'registered'  => mysql_to_rfc3339( $user->user_registered ) . 'Z',
			'last_login'  => $last ? mysql_to_rfc3339( $last ) . 'Z' : '',
			'plans'       => array_map(
				static function ( $m ) {
					return array(
						'id'     => $m['plan_id'],
						'name'   => $m['plan_name'],
						'color'  => $m['plan_color'],
						'status' => $m['status'],
					);
				},
				$active
			),
			'completion'  => self::completion( $user->ID ),
		);
	}

	/**
	 * Profile completeness percentage.
	 *
	 * @param int $user_id User.
	 * @return int
	 */
	public static function completion( $user_id ) {
		$user = get_userdata( $user_id );
		if ( ! $user ) {
			return 0;
		}
		$checks = array(
			(bool) $user->first_name,
			(bool) $user->last_name,
			(bool) $user->description,
			(bool) get_user_meta( $user_id, 'memzu_avatar', true ),
			(bool) $user->user_url,
		);
		foreach ( Memzu_Fields::profile_fields() as $name => $field ) {
			if ( in_array( $name, Memzu_Fields::user_columns(), true ) ) {
				continue;
			}
			$value    = get_user_meta( $user_id, Memzu_Fields::meta_key( $name ), true );
			$checks[] = '' !== ( is_array( $value ) ? implode( '', $value ) : (string) $value );
		}
		return (int) round( count( array_filter( $checks ) ) / max( 1, count( $checks ) ) * 100 );
	}
}
