<?php
/**
 * Front-end registration, email confirmation and spam protection.
 *
 * @package Memzu
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Registration.
 */
class Memzu_Registration {

	/**
	 * Hooks.
	 */
	public static function init() {
		// Public write endpoints: nonce + validation + rate limits, no capability (visitors are logged out).
		add_action( 'wp_ajax_nopriv_memzu_register', array( __CLASS__, 'ajax_register' ) );
		add_action( 'wp_ajax_memzu_register', array( __CLASS__, 'ajax_register' ) );
		add_action( 'wp_ajax_nopriv_memzu_check', array( __CLASS__, 'ajax_check' ) );
		add_action( 'wp_ajax_nopriv_memzu_resend', array( __CLASS__, 'ajax_resend' ) );
		add_action( 'wp_ajax_nopriv_memzu_nonce', array( __CLASS__, 'ajax_nonce' ) );
		add_action( 'template_redirect', array( __CLASS__, 'verify_email' ) );
	}

	/**
	 * Signed timestamp for the time trap.
	 *
	 * @return string
	 */
	public static function time_token() {
		$t = time();
		return $t . '.' . substr( wp_hash( 'memzu_ts|' . $t ), 0, 16 );
	}

	/**
	 * Common anti-spam checks for public forms.
	 *
	 * @param array  $post   Unslashed POST.
	 * @param string $bucket Rate limit bucket.
	 * @return true|WP_Error|string True on pass, 'bot' for silent success, WP_Error otherwise.
	 */
	public static function guard( $post, $bucket ) {
		if ( memzu_get( 'registration.time_trap', true ) && 'register' === $bucket ) {
			$parts = explode( '.', isset( $post['memzu_ts'] ) ? sanitize_text_field( $post['memzu_ts'] ) : '' );
			if ( 2 !== count( $parts ) || ! hash_equals( substr( wp_hash( 'memzu_ts|' . (int) $parts[0] ), 0, 16 ), $parts[1] ) || time() - (int) $parts[0] < 3 ) {
				return new WP_Error( 'memzu_too_fast', __( 'That was a little too fast. Please wait a moment and try again.', 'memzu-membership' ) );
			}
		}
		if ( memzu_rate_limited( $bucket, 'register' === $bucket ? 8 : 20, 15 * MINUTE_IN_SECONDS ) ) {
			return new WP_Error( 'memzu_rate', __( 'Too many attempts. Please wait a few minutes.', 'memzu-membership' ) );
		}
		/**
		 * Extra anti-spam checks: true to pass, 'bot' to drop silently, or a WP_Error.
		 *
		 * @param true|string|WP_Error $result Result.
		 * @param array                $post   Submitted data.
		 * @param string               $bucket Form kind.
		 */
		return apply_filters( 'memzu_guard', true, $post, $bucket );
	}

	/**
	 * Verifies a form nonce.
	 *
	 * @param int $form_id Form.
	 * @return bool
	 */
	public static function check_nonce( $form_id ) {
		return isset( $_POST['memzu_nonce'] ) && wp_verify_nonce( sanitize_text_field( wp_unslash( $_POST['memzu_nonce'] ) ), 'memzu_form_' . $form_id );
	}

	/**
	 * Sends a JSON error.
	 *
	 * @param string $message Message.
	 * @param array  $errors  Field errors.
	 * @param int    $status  HTTP status.
	 */
	public static function fail( $message, $errors = array(), $status = 400 ) {
		wp_send_json_error(
			array(
				'message' => $message,
				'errors'  => (object) $errors,
			),
			$status
		);
	}

	/**
	 * Handles a registration submission.
	 */
	public static function ajax_register() {
		$form_id = isset( $_POST['memzu_form'] ) ? absint( $_POST['memzu_form'] ) : 0; // phpcs:ignore WordPress.Security.NonceVerification.Missing -- The form ID names the nonce checked on the next line.
		if ( ! self::check_nonce( $form_id ) ) {
			self::fail( __( 'Your session expired. Please try again.', 'memzu-membership' ), array(), 403 );
		}
		if ( is_user_logged_in() ) {
			self::fail( __( 'You are already logged in.', 'memzu-membership' ) );
		}
		if ( ! memzu_get( 'registration.open', true ) ) {
			self::fail( __( 'Registration is currently closed.', 'memzu-membership' ) );
		}

		$form = Memzu_Forms::get( $form_id );
		if ( ! $form || 'register' !== $form['schema']['type'] ) {
			self::fail( __( 'This form is not available.', 'memzu-membership' ) );
		}

		$post  = memzu_posted( $form['schema'] ); // Nonce checked by check_nonce() above.
		$guard = self::guard( $post, 'register' );
		if ( 'bot' === $guard ) {
			wp_send_json_success( array( 'message' => __( 'Thanks for signing up!', 'memzu-membership' ) ) );
		}
		if ( is_wp_error( $guard ) ) {
			self::fail( $guard->get_error_message() );
		}

		$schema    = $form['schema'];
		$collected = Memzu_Fields::collect( $schema, $post, array( 'context' => 'register' ) );
		$values    = $collected['values'];
		$errors    = $collected['errors'];
		$by_type   = array();
		foreach ( $schema['fields'] as $field ) {
			$by_type[ $field['type'] ] = $field;
		}

		if ( ! isset( $by_type['user_email'] ) ) {
			self::fail( __( 'This form has no email field. Please contact the site owner.', 'memzu-membership' ) );
		}

		$email = isset( $values['user_email'] ) ? $values['user_email'] : '';
		if ( $email && ! isset( $errors[ $by_type['user_email']['id'] ] ) ) {
			if ( email_exists( $email ) ) {
				$errors[ $by_type['user_email']['id'] ] = __( 'An account with this email already exists. Try logging in instead.', 'memzu-membership' );
			}
		}

		if ( isset( $by_type['user_login'], $values['user_login'] ) && $values['user_login'] && username_exists( $values['user_login'] ) ) {
			$errors[ $by_type['user_login']['id'] ] = __( 'This username is taken. Try another one.', 'memzu-membership' );
		}

		/**
		 * Extra sign-up checks (field id => message; '_form' for the whole form).
		 *
		 * @param array $errors  Errors.
		 * @param array $values  Values by field name.
		 * @param array $by_type Fields by type.
		 * @param array $schema  Form schema.
		 */
		$errors = (array) apply_filters( 'memzu_registration_errors', $errors, $values, $by_type, $schema );

		if ( $errors ) {
			$first = reset( $errors );
			self::fail( isset( $errors['_form'] ) ? $first : __( 'Please fix the highlighted fields.', 'memzu-membership' ), $errors );
		}

		// Username.
		$login = isset( $values['user_login'] ) && $values['user_login'] ? $values['user_login'] : self::make_username( $email, $values );

		// Password.
		$generated = empty( $values['user_pass'] );
		$password  = $generated ? wp_generate_password( 20, true, true ) : $values['user_pass'];

		// Role: never anything that can manage the site.
		$role = $schema['settings']['role'] ? $schema['settings']['role'] : memzu_get( 'registration.default_role', 'subscriber' );
		$role = self::safe_role( $role );

		$display = isset( $values['display_name'] ) && $values['display_name'] ? $values['display_name'] : trim( ( isset( $values['first_name'] ) ? $values['first_name'] : '' ) . ' ' . ( isset( $values['last_name'] ) ? $values['last_name'] : '' ) );

		$user_id = wp_insert_user(
			array(
				'user_login'   => $login,
				'user_email'   => $email,
				'user_pass'    => $password,
				'role'         => $role,
				'first_name'   => isset( $values['first_name'] ) ? $values['first_name'] : '',
				'last_name'    => isset( $values['last_name'] ) ? $values['last_name'] : '',
				'display_name' => $display ? $display : $login,
				'nickname'     => $display ? $display : $login,
			)
		);

		if ( is_wp_error( $user_id ) ) {
			self::fail( $user_id->get_error_message() );
		}

		$upload_errors = Memzu_Fields::save( $user_id, $schema, $values, $collected['files'] );

		update_user_meta( $user_id, 'memzu_form', $form_id );

		// Status.
		$approval = $schema['settings']['approval'] ? $schema['settings']['approval'] : memzu_get( 'registration.approval', 'auto' );
		$status   = 'approved';
		if ( 'email' === $approval || 'email_admin' === $approval ) {
			$status = 'unverified';
		} elseif ( 'admin' === $approval ) {
			$status = 'pending';
		}
		update_user_meta( $user_id, Memzu_Users::STATUS_META, $status );
		if ( 'email_admin' === $approval ) {
			update_user_meta( $user_id, 'memzu_needs_admin', 1 );
		}

		// Membership.
		$redirect = '';
		$plan_id  = isset( $values['plan'] ) ? absint( $values['plan'] ) : 0;
		if ( ! $plan_id && isset( $post['memzu_plan'] ) ) {
			$plan_id = absint( $post['memzu_plan'] );
			$plan_id = Memzu_Plans::sellable( Memzu_Plans::get( $plan_id ) ) ? $plan_id : 0;
		}
		if ( $plan_id ) {
			$plan = Memzu_Plans::get( $plan_id );
			if ( $plan && Memzu_Plans::is_free( $plan ) ) {
				Memzu_Memberships::create( $user_id, $plan_id, 'approved' === $status ? 'active' : 'pending', array( 'gateway' => 'free' ) );
			} elseif ( $plan ) {
				$redirect = memzu_page_url( 'checkout', array( 'plan' => $plan['slug'] ) );
			}
		}

		// Emails.
		if ( 'unverified' === $status ) {
			self::send_verification( $user_id );
		} elseif ( 'pending' === $status ) {
			Memzu_Emails::send( 'pending_approval', $user_id );
		} elseif ( $generated ) {
			self::send_set_password( $user_id );
		} else {
			Memzu_Emails::send( 'welcome', $user_id );
		}
		if ( memzu_get( 'registration.notify_admin', true ) ) {
			Memzu_Emails::send( 'admin_new_user', $user_id );
		}

		Memzu_Activity::log( 'user.registered', $user_id, sprintf( /* translators: %s: form title */ __( 'Signed up with “%s”', 'memzu-membership' ), $form['title'] ) );
		/**
		 * A sign-up or login form was submitted successfully.
		 *
		 * @param int $form_id Form.
		 */
		do_action( 'memzu_form_submitted', $form_id );
		delete_transient( 'memzu_queue_count' );
		do_action( 'memzu_user_registered', $user_id, $values, $form_id );

		// Log in.
		$auto = 'inherit' === $schema['settings']['auto_login'] ? memzu_get( 'registration.auto_login', true ) : 'yes' === $schema['settings']['auto_login'];
		// Signs in through wp_signon() with the password the person just chose, so every
		// authentication check (security and login-limit plugins) still runs.
		if ( 'approved' === $status && ( $auto || $redirect ) && ! $generated ) {
			$signed = wp_signon(
				array(
					'user_login'    => $login,
					'user_password' => $password,
					'remember'      => false,
				),
				is_ssl()
			);
			if ( is_wp_error( $signed ) ) {
				$auto = false;
			}
		}

		$messages = array(
			'approved'   => $generated ? __( 'Your account is ready! We emailed you a link to set your password.', 'memzu-membership' ) : __( 'Your account is ready. Welcome aboard!', 'memzu-membership' ),
			'unverified' => __( 'Almost there! We sent a confirmation link to your inbox.', 'memzu-membership' ),
			'pending'    => memzu_get( 'registration.pending_message' ) ? wp_strip_all_tags( memzu_get( 'registration.pending_message' ) ) : __( 'Thanks! Your account is waiting for approval. We will email you soon.', 'memzu-membership' ),
		);
		$message  = $schema['settings']['success_message'] && 'approved' === $status ? wp_strip_all_tags( $schema['settings']['success_message'] ) : $messages[ $status ];

		if ( ! $redirect && 'approved' === $status && $auto && ! $generated ) {
			$redirect = $schema['settings']['redirect'] ? $schema['settings']['redirect'] : memzu_get( 'registration.redirect' );
			$redirect = $redirect ? $redirect : memzu_page_url( 'account' );
		}
		if ( 'approved' !== $status ) {
			$redirect = '';
		}

		wp_send_json_success(
			array(
				'message'  => $message,
				'status'   => $status,
				'redirect' => $redirect ? wp_validate_redirect( $redirect, memzu_page_url( 'account' ) ) : '',
				'warnings' => (object) $upload_errors,
			)
		);
	}

	/**
	 * Picks a role that can never manage the site.
	 *
	 * @param string $role Role.
	 * @return string
	 */
	public static function safe_role( $role ) {
		$object = get_role( (string) $role );
		if ( ! $object ) {
			return 'subscriber';
		}
		// Only roles that can do no more than read: a public form or a plan never hands out more.
		foreach ( (array) $object->capabilities as $cap => $granted ) {
			if ( $granted && ! in_array( $cap, array( 'read', 'level_0' ), true ) ) {
				return 'subscriber';
			}
		}
		return $role;
	}

	/**
	 * Builds a unique username from the email or name.
	 *
	 * @param string $email  Email.
	 * @param array  $values Values.
	 * @return string
	 */
	public static function make_username( $email, $values ) {
		$base = '';
		if ( 'name' === memzu_get( 'registration.username_from', 'email' ) && ! empty( $values['first_name'] ) ) {
			$base = $values['first_name'] . ( ! empty( $values['last_name'] ) ? '.' . $values['last_name'] : '' );
		}
		if ( ! $base ) {
			$base = strstr( $email, '@', true );
		}
		$base = sanitize_user( strtolower( remove_accents( $base ) ), true );
		$base = preg_replace( '/[^a-z0-9._-]/', '', $base );
		$base = strlen( $base ) < 3 ? 'member' . $base : substr( $base, 0, 40 );
		$name = $base;
		$i    = 1;
		while ( username_exists( $name ) ) {
			++$i;
			$name = $base . $i;
		}
		return $name;
	}

	/**
	 * Emails a confirmation link.
	 *
	 * @param int $user_id User.
	 */
	public static function send_verification( $user_id ) {
		$token = memzu_token( 40 );
		update_user_meta( $user_id, 'memzu_verify_token', wp_hash( $token ) . '|' . ( time() + 2 * DAY_IN_SECONDS ) );
		$url = memzu_page_url(
			'login',
			array(
				'memzu_verify' => $token,
				'uid'          => $user_id,
			)
		);
		Memzu_Emails::send( 'verify_email', $user_id, array( 'verify_url' => $url ) );
	}

	/**
	 * Emails a link to choose a password (for forms without a password field).
	 *
	 * @param int $user_id User.
	 */
	public static function send_set_password( $user_id ) {
		$user = get_userdata( $user_id );
		$key  = get_password_reset_key( $user );
		if ( is_wp_error( $key ) ) {
			return;
		}
		Memzu_Emails::send( 'welcome', $user_id );
		Memzu_Emails::send( 'password_reset', $user_id, array( 'reset_url' => Memzu_Login::reset_url( $user, $key ) ) );
	}

	/**
	 * Confirms an email address from the link. Does not log the user in.
	 */
	public static function verify_email() {
		// phpcs:disable WordPress.Security.NonceVerification.Recommended -- The token itself is the proof; it is single-use and expires.
		if ( empty( $_GET['memzu_verify'] ) || empty( $_GET['uid'] ) ) {
			return;
		}
		$token   = sanitize_text_field( wp_unslash( $_GET['memzu_verify'] ) );
		$user_id = absint( $_GET['uid'] );
		// phpcs:enable
		$stored = (string) get_user_meta( $user_id, 'memzu_verify_token', true );
		$parts  = explode( '|', $stored );
		$ok     = 2 === count( $parts ) && (int) $parts[1] > time() && hash_equals( $parts[0], wp_hash( $token ) );

		if ( ! $ok ) {
			wp_safe_redirect( memzu_page_url( 'login', array( 'memzu_notice' => 'verify_failed' ) ) );
			exit;
		}

		delete_user_meta( $user_id, 'memzu_verify_token' );
		update_user_meta( $user_id, 'memzu_email_verified', memzu_now() );
		Memzu_Activity::log( 'user.verified', $user_id, __( 'Confirmed their email address', 'memzu-membership' ) );

		if ( get_user_meta( $user_id, 'memzu_needs_admin', true ) ) {
			delete_user_meta( $user_id, 'memzu_needs_admin' );
			update_user_meta( $user_id, Memzu_Users::STATUS_META, 'pending' );
			Memzu_Emails::send( 'pending_approval', $user_id );
			wp_safe_redirect( memzu_page_url( 'login', array( 'memzu_notice' => 'verified_pending' ) ) );
			exit;
		}

		Memzu_Users::set_status( $user_id, 'approved' );
		wp_safe_redirect( memzu_page_url( 'login', array( 'memzu_notice' => 'verified' ) ) );
		exit;
	}

	/**
	 * Live username / email availability.
	 * Public read with a nonce and a rate limit to slow down account enumeration.
	 */
	public static function ajax_check() {
		check_ajax_referer( 'memzu_public', 'nonce' );
		if ( memzu_rate_limited( 'check', 40, 10 * MINUTE_IN_SECONDS ) ) {
			wp_send_json_error( array(), 429 );
		}
		$what  = isset( $_POST['what'] ) ? sanitize_key( wp_unslash( $_POST['what'] ) ) : '';
		$value = isset( $_POST['value'] ) ? sanitize_text_field( wp_unslash( $_POST['value'] ) ) : '';

		if ( 'username' === $what ) {
			$clean = sanitize_user( $value, true );
			$taken = $clean && ( username_exists( $clean ) || ! validate_username( $clean ) );
			$hints = array();
			if ( $taken && strlen( $clean ) >= 3 ) {
				foreach ( array( wp_rand( 10, 99 ), gmdate( 'y' ), '_' . wp_rand( 1, 9 ) ) as $suffix ) {
					if ( ! username_exists( $clean . $suffix ) ) {
						$hints[] = $clean . $suffix;
					}
				}
			}
			wp_send_json_success(
				array(
					'available'   => ! $taken,
					'suggestions' => $hints,
				)
			);
		}
		if ( 'email' === $what ) {
			$email = sanitize_email( $value );
			wp_send_json_success(
				array(
					'available' => ! email_exists( $email ),
					/** This filter is documented in includes/class-memzu-registration.php */
					'domain'    => is_email( $email ) ? (string) apply_filters( 'memzu_email_rule_error', '', $email ) : '',
				)
			);
		}
		wp_send_json_error();
	}

	/**
	 * Resends the confirmation email. Always answers the same way.
	 */
	public static function ajax_resend() {
		check_ajax_referer( 'memzu_public', 'nonce' );
		$email = isset( $_POST['email'] ) ? sanitize_email( wp_unslash( $_POST['email'] ) ) : '';
		if ( ! memzu_rate_limited( 'resend', 3, 30 * MINUTE_IN_SECONDS ) && is_email( $email ) ) {
			$user = get_user_by( 'email', $email );
			if ( $user && 'unverified' === Memzu_Users::status( $user->ID ) ) {
				self::send_verification( $user->ID );
			}
		}
		wp_send_json_success( array( 'message' => __( 'If that account needs confirming, a new link is on its way.', 'memzu-membership' ) ) );
	}

	/**
	 * Fresh nonces for pages served from a cache (logged-out visitors only).
	 */
	public static function ajax_nonce() {
		$form = isset( $_POST['form'] ) ? absint( $_POST['form'] ) : 0; // phpcs:ignore WordPress.Security.NonceVerification.Missing -- Returns a new nonce; changes nothing.
		wp_send_json_success(
			array(
				'form'   => $form ? wp_create_nonce( 'memzu_form_' . $form ) : '',
				'public' => wp_create_nonce( 'memzu_public' ),
			)
		);
	}
}
