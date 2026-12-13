<?php
/**
 * Member account area: overview, profile, membership, payments, security and privacy.
 *
 * @package Memzu
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Account.
 */
class Memzu_Account {

	/**
	 * Hooks.
	 */
	public static function init() {
		// Privileged for the member's own account: nonce + logged-in check, acting only on the current user.
		add_action( 'wp_ajax_memzu_profile', array( __CLASS__, 'ajax_profile' ) );
		add_action( 'wp_ajax_memzu_password', array( __CLASS__, 'ajax_password' ) );
		add_action( 'wp_ajax_memzu_cancel', array( __CLASS__, 'ajax_cancel' ) );
		add_action( 'wp_ajax_memzu_sessions', array( __CLASS__, 'ajax_sessions' ) );
		add_action( 'wp_ajax_memzu_privacy', array( __CLASS__, 'ajax_privacy' ) );
		add_action( 'template_redirect', array( __CLASS__, 'confirm_email_change' ) );
	}

	/**
	 * Starts an email change: the new address gets a link, and the account keeps the old
	 * address until the link is opened (as WordPress does on the profile screen).
	 *
	 * @param WP_User $user  Member.
	 * @param string  $email New address.
	 * @return bool Sent.
	 */
	public static function request_email_change( $user, $email ) {
		$key = wp_generate_password( 32, false );
		update_user_meta(
			$user->ID,
			'memzu_pending_email',
			array(
				'email'   => $email,
				'hash'    => wp_hash( $key ),
				'expires' => time() + DAY_IN_SECONDS,
			)
		);
		$url = add_query_arg(
			array(
				'memzu_email_change' => $key,
				'uid'                => $user->ID,
			),
			memzu_page_url( 'account' )
		);
		Memzu_Activity::log( 'user.email_change_requested', $user->ID, __( 'Asked to change their email address', 'memzu-membership' ) );
		return Memzu_Emails::send( 'email_change', $user->ID, array( 'confirm_url' => $url ), $email );
	}

	/**
	 * Opens the link from the confirmation email. Works only for the logged-in owner of the account.
	 */
	public static function confirm_email_change() {
		// phpcs:disable WordPress.Security.NonceVerification.Recommended -- The secret key in the link is checked against its stored hash below.
		if ( empty( $_GET['memzu_email_change'] ) || empty( $_GET['uid'] ) ) {
			return;
		}
		$key     = sanitize_text_field( wp_unslash( $_GET['memzu_email_change'] ) );
		$user_id = absint( $_GET['uid'] );
		// phpcs:enable
		if ( ! is_user_logged_in() ) {
			wp_safe_redirect( wp_login_url( add_query_arg( array( 'memzu_email_change' => $key, 'uid' => $user_id ), memzu_page_url( 'account' ) ) ) );
			exit;
		}
		$pending = get_user_meta( $user_id, 'memzu_pending_email', true );
		$ok      = get_current_user_id() === $user_id && is_array( $pending ) && ! empty( $pending['hash'] ) && hash_equals( $pending['hash'], wp_hash( $key ) ) && (int) $pending['expires'] > time();
		$owner   = $ok ? email_exists( $pending['email'] ) : false;
		$result  = 'email_failed';
		if ( $ok && ( ! $owner || (int) $owner === $user_id ) && is_email( $pending['email'] ) ) {
			wp_update_user(
				array(
					'ID'         => $user_id,
					'user_email' => $pending['email'],
				)
			);
			delete_user_meta( $user_id, 'memzu_pending_email' );
			Memzu_Activity::log( 'user.email_changed', $user_id, __( 'Confirmed a new email address', 'memzu-membership' ) );
			$result = 'email_changed';
		}
		wp_safe_redirect( add_query_arg( 'memzu_notice', $result, memzu_page_url( 'account' ) ) );
		exit;
	}

	/**
	 * Verifies the account nonce and returns the current user.
	 *
	 * @return WP_User
	 */
	private static function guard() {
		if ( ! check_ajax_referer( 'memzu_account', 'nonce', false ) ) {
			Memzu_Registration::fail( __( 'Your session expired. Please reload the page.', 'memzu-membership' ), array(), 403 );
		}
		$user = wp_get_current_user();
		if ( ! $user->exists() ) {
			Memzu_Registration::fail( __( 'Please log in again.', 'memzu-membership' ), array(), 401 );
		}
		return $user;
	}

	/**
	 * Fields a member can edit on their profile.
	 *
	 * @param int $user_id User.
	 * @return array Schema.
	 */
	public static function profile_schema( $user_id ) {
		$form_id = (int) get_user_meta( $user_id, 'memzu_form', true );
		$form    = $form_id ? Memzu_Forms::get( $form_id ) : null;
		if ( ! $form || 'register' !== $form['schema']['type'] ) {
			$form = Memzu_Forms::get( Memzu_Forms::default_id( 'register' ) );
		}
		$fields = array();
		$have   = array();
		/**
		 * Field types left out of the account page's profile form.
		 *
		 * @param string[] $skip Types.
		 */
		$skip   = (array) apply_filters( 'memzu_profile_skip_types', Memzu_Fields::signup_only_types() );
		foreach ( $form ? $form['schema']['fields'] : array() as $field ) {
			if ( in_array( $field['type'], $skip, true ) || empty( $field['editable'] ) && ! in_array( $field['type'], Memzu_Fields::layout_types(), true ) ) {
				continue;
			}
			/**
			 * A sign-up form field as the account page's profile form uses it.
			 *
			 * @param array $field Field.
			 */
			$field = (array) apply_filters( 'memzu_profile_field', $field );
			if ( 'user_login' === $field['type'] ) {
				$field['required'] = false;
			}
			$fields[]               = $field;
			$have[ $field['type'] ] = true;
		}

		$core = array(
			'avatar'       => array( __( 'Profile photo', 'memzu-membership' ), 'full' ),
			'first_name'   => array( __( 'First name', 'memzu-membership' ), 'half' ),
			'last_name'    => array( __( 'Last name', 'memzu-membership' ), 'half' ),
			'display_name' => array( __( 'Public name', 'memzu-membership' ), 'full' ),
			'user_email'   => array( __( 'Email', 'memzu-membership' ), 'full' ),
			'description'  => array( __( 'Bio', 'memzu-membership' ), 'full' ),
		);
		$prepend = array();
		foreach ( $core as $type => $meta ) {
			if ( isset( $have[ $type ] ) || ( 'avatar' === $type && ! memzu_get( 'account.avatar_upload', true ) ) ) {
				continue;
			}
			$prepend[] = Memzu_Fields::sanitize_field(
				array(
					'id'       => 'p_' . $type,
					'type'     => $type,
					'label'    => $meta[0],
					'width'    => $meta[1],
					'required' => 'user_email' === $type,
					'max_size' => memzu_get( 'account.max_avatar_kb', 2048 ),
				)
			);
		}

		return array(
			'type'     => 'register',
			'fields'   => array_merge( $prepend, $fields ),
			'style'    => $form ? $form['schema']['style'] : Memzu_Forms::style_defaults(),
			'settings' => Memzu_Forms::settings_defaults(),
		);
	}

	/**
	 * Saves the profile.
	 */
	public static function ajax_profile() {
		$user   = self::guard();
		$schema = self::profile_schema( $user->ID );
		$post   = memzu_posted( $schema ); // Nonce checked in guard().

		$collected = Memzu_Fields::collect(
			$schema,
			$post,
			array(
				'context' => 'profile',
				'user_id' => $user->ID,
			)
		);
		$errors    = $collected['errors'];
		$values    = $collected['values'];

		if ( isset( $values['user_email'] ) && $values['user_email'] !== $user->user_email ) {
			$owner = email_exists( $values['user_email'] );
			if ( $owner && (int) $owner !== $user->ID ) {
				foreach ( $schema['fields'] as $field ) {
					if ( 'user_email' === $field['type'] ) {
						$errors[ $field['id'] ] = __( 'Another account uses this email.', 'memzu-membership' );
					}
				}
			}
		}
		if ( $errors ) {
			Memzu_Registration::fail( __( 'Please fix the highlighted fields.', 'memzu-membership' ), $errors );
		}

		$message = __( 'Profile saved.', 'memzu-membership' );
		if ( isset( $values['user_email'] ) && $values['user_email'] && $values['user_email'] !== $user->user_email ) {
			self::request_email_change( $user, $values['user_email'] );
			/* translators: %s: new email address */
			$message = sprintf( __( 'Profile saved. We sent a link to %s: your email changes when you open it.', 'memzu-membership' ), $values['user_email'] );
		}
		unset( $values['user_email'] );
		$upload_errors = Memzu_Fields::save( $user->ID, $schema, $values, $collected['files'] );
		if ( $upload_errors ) {
			Memzu_Registration::fail( reset( $upload_errors ), $upload_errors );
		}

		Memzu_Activity::log( 'user.profile_updated', $user->ID, __( 'Updated their profile', 'memzu-membership' ) );
		wp_send_json_success(
			array(
				'message'    => $message,
				'avatar'     => get_avatar_url( $user->ID, array( 'size' => 160 ) ),
				'name'       => get_userdata( $user->ID )->display_name,
				'completion' => Memzu_Users::completion( $user->ID ),
			)
		);
	}

	/**
	 * Changes the password.
	 */
	public static function ajax_password() {
		$user = self::guard();
		// phpcs:disable WordPress.Security.ValidatedSanitizedInput.InputNotSanitized, WordPress.Security.NonceVerification.Missing -- Passwords are not altered; nonce checked in guard().
		$current = isset( $_POST['current'] ) ? (string) wp_unslash( $_POST['current'] ) : '';
		$new     = isset( $_POST['pass1'] ) ? (string) wp_unslash( $_POST['pass1'] ) : '';
		$confirm = isset( $_POST['pass2'] ) ? (string) wp_unslash( $_POST['pass2'] ) : '';
		// phpcs:enable

		if ( ! wp_check_password( $current, $user->user_pass, $user->ID ) ) {
			Memzu_Registration::fail( __( 'Your current password is not correct.', 'memzu-membership' ), array( 'current' => __( 'Not correct.', 'memzu-membership' ) ) );
		}
		if ( strlen( $new ) < 8 || Memzu_Fields::strength( $new ) < (int) memzu_get( 'registration.min_strength', 2 ) ) {
			Memzu_Registration::fail( __( 'Please choose a stronger password.', 'memzu-membership' ), array( 'pass1' => __( 'Too weak.', 'memzu-membership' ) ) );
		}
		if ( $new !== $confirm ) {
			Memzu_Registration::fail( __( 'The passwords do not match.', 'memzu-membership' ), array( 'pass2' => __( 'Does not match.', 'memzu-membership' ) ) );
		}

		// wp_update_user() changes the password the WordPress way: it emails the member and keeps this
		// session signed in. Other devices are signed out.
		wp_update_user(
			array(
				'ID'        => $user->ID,
				'user_pass' => $new,
			)
		);
		WP_Session_Tokens::get_instance( $user->ID )->destroy_others( wp_get_session_token() );
		Memzu_Activity::log( 'security.password_changed', $user->ID, __( 'Changed their password', 'memzu-membership' ) );
		wp_send_json_success( array( 'message' => __( 'Password updated.', 'memzu-membership' ) ) );
	}

	/**
	 * Cancels one of the member's memberships.
	 */
	public static function ajax_cancel() {
		$user = self::guard();
		$id   = isset( $_POST['membership'] ) ? absint( $_POST['membership'] ) : 0; // phpcs:ignore WordPress.Security.NonceVerification.Missing -- Nonce checked in guard().
		$m    = Memzu_Memberships::get( $id );
		if ( ! $m || $m['user_id'] !== $user->ID ) {
			Memzu_Registration::fail( __( 'Membership not found.', 'memzu-membership' ), array(), 404 );
		}
		Memzu_Memberships::cancel( $id );
		$m = Memzu_Memberships::get( $id );
		wp_send_json_success(
			array(
				'message' => 'cancelled' === $m['status']
					/* translators: %s: date */
					? sprintf( __( 'Cancelled. You keep access until %s.', 'memzu-membership' ), memzu_date( $m['expires_raw'] ) )
					: __( 'Your membership was cancelled.', 'memzu-membership' ),
			)
		);
	}

	/**
	 * Logs out every other device.
	 */
	public static function ajax_sessions() {
		$user = self::guard();
		WP_Session_Tokens::get_instance( $user->ID )->destroy_others( wp_get_session_token() );
		Memzu_Activity::log( 'security.sessions', $user->ID, __( 'Logged out other devices', 'memzu-membership' ) );
		wp_send_json_success( array( 'message' => __( 'All other devices were logged out.', 'memzu-membership' ) ) );
	}

	/**
	 * Data export or account removal.
	 */
	public static function ajax_privacy() {
		$user = self::guard();
		$what = isset( $_POST['what'] ) ? sanitize_key( wp_unslash( $_POST['what'] ) ) : ''; // phpcs:ignore WordPress.Security.NonceVerification.Missing -- Nonce checked in guard().

		if ( 'export' === $what ) {
			$request = wp_create_user_request( $user->user_email, 'export_personal_data' );
			if ( is_wp_error( $request ) ) {
				Memzu_Registration::fail( $request->get_error_message() );
			}
			wp_send_user_request( $request );
			wp_send_json_success( array( 'message' => __( 'Check your email to confirm the export. We will send you a download link.', 'memzu-membership' ) ) );
		}

		if ( 'delete' === $what ) {
			if ( ! memzu_get( 'account.allow_delete', true ) || user_can( $user, 'edit_posts' ) ) {
				Memzu_Registration::fail( __( 'Please contact us to remove this account.', 'memzu-membership' ) );
			}
			if ( 'instant' === memzu_get( 'account.delete_mode', 'request' ) ) {
				$password = isset( $_POST['password'] ) ? (string) wp_unslash( $_POST['password'] ) : ''; // phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized, WordPress.Security.NonceVerification.Missing -- Password, nonce checked in guard().
				if ( ! wp_check_password( $password, $user->user_pass, $user->ID ) ) {
					Memzu_Registration::fail( __( 'Your password is not correct.', 'memzu-membership' ), array( 'password' => __( 'Not correct.', 'memzu-membership' ) ) );
				}
				foreach ( Memzu_Memberships::for_user( $user->ID ) as $m ) {
					if ( $m['has_access'] ) {
						Memzu_Memberships::cancel( $m['id'], true, false );
					}
				}
				// wp_delete_user() lives in an admin file that the front end does not load.
				if ( ! function_exists( 'wp_delete_user' ) ) {
					require_once ABSPATH . 'wp-admin/includes/user.php';
				}
				wp_logout();
				wp_delete_user( $user->ID );
				wp_send_json_success(
					array(
						'message'  => __( 'Your account was deleted. Goodbye!', 'memzu-membership' ),
						'redirect' => home_url( '/' ),
					)
				);
			}
			$request = wp_create_user_request( $user->user_email, 'remove_personal_data' );
			if ( is_wp_error( $request ) ) {
				Memzu_Registration::fail( $request->get_error_message() );
			}
			wp_send_user_request( $request );
			update_user_meta( $user->ID, 'memzu_delete_requested', memzu_now() );
			Memzu_Activity::log( 'privacy.delete_requested', $user->ID, __( 'Asked for their account to be deleted', 'memzu-membership' ) );
			wp_send_json_success( array( 'message' => __( 'Request received. Confirm it from your email and our team will remove your account.', 'memzu-membership' ) ) );
		}

		wp_send_json_error();
	}

	/**
	 * Renders [memzu_account].
	 *
	 * @return string
	 */
	public static function render() {
		if ( ! is_user_logged_in() ) {
			return '<div class="mz-account-guest">' . Memzu_Frontend::login_shortcode( array( 'redirect' => memzu_page_url( 'account' ) ) ) . '</div>';
		}
		$user   = wp_get_current_user();
		$schema = self::profile_schema( $user->ID );
		$tab    = isset( $_GET['tab'] ) ? sanitize_key( wp_unslash( $_GET['tab'] ) ) : 'overview'; // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- Display only.

		return memzu_template(
			'account',
			array(
				'user'        => $user,
				'tab'         => $tab,
				'schema'      => $schema,
				'values'      => Memzu_Fields::user_values( $user->ID, $schema ),
				'memberships' => Memzu_Memberships::for_user( $user->ID ),
				'payments'    => Memzu_Payments::query(
					array(
						'user_id'  => $user->ID,
						'per_page' => 50,
					)
				)['items'],
				'completion'  => Memzu_Users::completion( $user->ID ),
				'plans'       => Memzu_Plans::all(
					array(
						'sellable'   => true,
						'status'     => 'active',
						'visibility' => 'public',
					)
				),
			)
		);
	}
}
