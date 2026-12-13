<?php
/**
 * Front-end login, password reset, lockouts and redirects.
 *
 * @package Memzu
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Login.
 */
class Memzu_Login {

	/**
	 * Hooks.
	 */
	public static function init() {
		add_action( 'wp_ajax_nopriv_memzu_login', array( __CLASS__, 'ajax_login' ) );
		add_action( 'wp_ajax_memzu_login', array( __CLASS__, 'ajax_login' ) );
		add_action( 'wp_ajax_nopriv_memzu_lost', array( __CLASS__, 'ajax_lost' ) );
		add_action( 'wp_ajax_nopriv_memzu_reset', array( __CLASS__, 'ajax_reset' ) );

		add_filter( 'authenticate', array( __CLASS__, 'check_lockout' ), 25, 2 );
		add_action( 'wp_login_failed', array( __CLASS__, 'record_failure' ) );
		add_action( 'wp_login', array( __CLASS__, 'clear_failures' ), 5 );
		add_filter( 'logout_redirect', array( __CLASS__, 'logout_redirect' ), 20, 3 );
		add_action( 'login_init', array( __CLASS__, 'replace_wp_login' ) );
		add_filter( 'login_url', array( __CLASS__, 'filter_login_url' ), 20, 2 );
		add_filter( 'register_url', array( __CLASS__, 'filter_register_url' ), 20 );
		add_filter( 'lostpassword_url', array( __CLASS__, 'filter_lost_url' ), 20, 2 );
	}

	/**
	 * Lockout key for this visitor + login.
	 *
	 * @param string $login Login.
	 * @return string
	 */
	private static function lock_key( $login ) {
		return 'memzu_lock_' . md5( strtolower( (string) $login ) . memzu_ip_hash() );
	}

	/**
	 * Blocks login while locked out.
	 *
	 * @param mixed  $user     User or error.
	 * @param string $username Login.
	 * @return mixed
	 */
	public static function check_lockout( $user, $username ) {
		if ( ! memzu_get( 'login.limit_attempts', true ) || ! $username ) {
			return $user;
		}
		$data = get_transient( self::lock_key( $username ) );
		if ( is_array( $data ) && ! empty( $data['until'] ) && $data['until'] > time() ) {
			$minutes = max( 1, (int) ceil( ( $data['until'] - time() ) / 60 ) );
			/* translators: %d: minutes */
			return new WP_Error( 'memzu_locked', sprintf( _n( 'Too many failed attempts. Try again in %d minute.', 'Too many failed attempts. Try again in %d minutes.', $minutes, 'memzu-membership' ), $minutes ) );
		}
		return $user;
	}

	/**
	 * Counts a failed login.
	 *
	 * @param string $username Login.
	 */
	public static function record_failure( $username ) {
		if ( ! memzu_get( 'login.limit_attempts', true ) ) {
			return;
		}
		$key  = self::lock_key( $username );
		$data = get_transient( $key );
		$data = is_array( $data ) ? $data : array(
			'count' => 0,
			'until' => 0,
		);
		++$data['count'];
		$minutes = max( 1, (int) memzu_get( 'login.lockout_minutes', 15 ) );
		if ( $data['count'] >= max( 2, (int) memzu_get( 'login.max_attempts', 5 ) ) ) {
			$data['until'] = time() + $minutes * MINUTE_IN_SECONDS;
			$data['count'] = 0;
			$user          = get_user_by( 'login', $username );
			$user          = $user ? $user : get_user_by( 'email', $username );
			if ( $user ) {
				Memzu_Activity::log( 'security.lockout', $user->ID, __( 'Login locked after too many failed attempts', 'memzu-membership' ) );
			}
		}
		set_transient( $key, $data, $minutes * MINUTE_IN_SECONDS );
	}

	/**
	 * Resets the counter after a successful login.
	 *
	 * @param string $login Login.
	 */
	public static function clear_failures( $login ) {
		delete_transient( self::lock_key( $login ) );
	}

	/**
	 * Attempts left before a lockout (for the UI hint).
	 *
	 * @param string $login Login.
	 * @return int
	 */
	private static function attempts_left( $login ) {
		$data = get_transient( self::lock_key( $login ) );
		$used = is_array( $data ) ? (int) $data['count'] : 0;
		return max( 0, (int) memzu_get( 'login.max_attempts', 5 ) - $used );
	}

	/**
	 * Handles the login form.
	 */
	public static function ajax_login() {
		$form_id = isset( $_POST['memzu_form'] ) ? absint( $_POST['memzu_form'] ) : 0; // phpcs:ignore WordPress.Security.NonceVerification.Missing -- The form ID names the nonce checked on the next line.
		if ( ! Memzu_Registration::check_nonce( $form_id ) ) {
			Memzu_Registration::fail( __( 'Your session expired. Please try again.', 'memzu-membership' ), array(), 403 );
		}
		if ( is_user_logged_in() ) {
			wp_send_json_success( array( 'redirect' => memzu_page_url( 'account' ) ) );
		}

		$form = Memzu_Forms::get( $form_id );
		if ( ! $form || 'login' !== $form['schema']['type'] ) {
			Memzu_Registration::fail( __( 'This form is not available.', 'memzu-membership' ) );
		}

		$post  = memzu_posted( $form['schema'] ); // Nonce checked by check_nonce() above.
		$guard = Memzu_Registration::guard( $post, 'login' );
		if ( 'bot' === $guard ) {
			Memzu_Registration::fail( __( 'The login details are not correct.', 'memzu-membership' ) );
		}
		if ( is_wp_error( $guard ) ) {
			Memzu_Registration::fail( $guard->get_error_message() );
		}

		$id_field   = '';
		$pass_field = '';
		foreach ( $form['schema']['fields'] as $field ) {
			if ( 'login_id' === $field['type'] ) {
				$id_field = $field['id'];
			} elseif ( 'login_password' === $field['type'] ) {
				$pass_field = $field['id'];
			}
		}

		$login    = isset( $post[ 'mz_' . $id_field ] ) ? sanitize_text_field( $post[ 'mz_' . $id_field ] ) : '';
		$password = isset( $post[ 'mz_' . $pass_field ] ) ? (string) $post[ 'mz_' . $pass_field ] : '';
		$remember = ! empty( $post['memzu_remember'] );

		$errors = array();
		if ( '' === $login ) {
			$errors[ $id_field ] = __( 'Please enter your username or email.', 'memzu-membership' );
		}
		if ( '' === $password ) {
			$errors[ $pass_field ] = __( 'Please enter your password.', 'memzu-membership' );
		}
		/**
		 * Extra checks on the login form (field id => message).
		 *
		 * @param array $errors Errors.
		 * @param array $form   Form.
		 * @param array $post   Submitted data.
		 */
		$errors = (array) apply_filters( 'memzu_login_form_errors', $errors, $form, $post );
		if ( $errors ) {
			Memzu_Registration::fail( __( 'Please fill in both fields.', 'memzu-membership' ), $errors );
		}

		$mode = memzu_get( 'login.login_with', 'both' );
		if ( is_email( $login ) ) {
			if ( 'username' === $mode ) {
				Memzu_Registration::fail( __( 'Please log in with your username.', 'memzu-membership' ), array( $id_field => __( 'Use your username here.', 'memzu-membership' ) ) );
			}
			$user  = get_user_by( 'email', $login );
			$login = $user ? $user->user_login : $login;
		} elseif ( 'email' === $mode ) {
			Memzu_Registration::fail( __( 'Please log in with your email address.', 'memzu-membership' ), array( $id_field => __( 'Use your email here.', 'memzu-membership' ) ) );
		}

		// Check the password without logging in yet: an extension may still ask for a second step.
		do_action( 'memzu_before_form_authenticate' );
		$user = wp_authenticate( $login, $password );
		do_action( 'memzu_after_form_authenticate' );

		if ( is_wp_error( $user ) ) {
			$code    = $user->get_error_code();
			// Wrong username / password stays vague (it must not reveal which accounts exist).
			// Messages from Memzu itself or other plugins (two-factor, security, lockouts) are shown as they are.
			$vague   = array( 'invalid_username', 'invalid_email', 'incorrect_password', 'empty_username', 'empty_password', 'authentication_failed' );
			$message = in_array( $code, $vague, true ) || '' === trim( wp_strip_all_tags( $user->get_error_message() ) ) ? __( 'The login details are not correct.', 'memzu-membership' ) : $user->get_error_message();
			$data    = array(
				'message' => wp_strip_all_tags( $message ),
				'errors'  => (object) array(),
				'code'    => $code,
			);
			if ( ! in_array( $code, array( 'memzu_locked', 'memzu_unverified', 'memzu_pending', 'memzu_rejected', 'memzu_suspended' ), true ) && memzu_get( 'login.limit_attempts', true ) ) {
				$left = self::attempts_left( $login );
				if ( $left > 0 && $left <= 2 ) {
					/* translators: %d: attempts */
					$data['hint'] = sprintf( _n( '%d attempt left before a short lockout.', '%d attempts left before a short lockout.', $left, 'memzu-membership' ), $left );
				}
			}
			wp_send_json_error( $data, 400 );
		}

		/** This action is documented in includes/class-memzu-registration.php */
		do_action( 'memzu_form_submitted', $form_id );

		$requested = isset( $post['redirect_to'] ) ? esc_url_raw( $post['redirect_to'] ) : '';
		$redirect  = $form['schema']['settings']['redirect'] ? $form['schema']['settings']['redirect'] : '';
		$redirect  = self::redirect_for( $user, $requested ? $requested : $redirect );

		/**
		 * A further login step added by another plugin. Return data for the form to show it, or null to log in now.
		 *
		 * @param array|null $step     Step data.
		 * @param WP_User    $user     User whose password was correct.
		 * @param bool       $remember Remember me.
		 * @param string     $redirect Destination after login.
		 */
		$step = apply_filters( 'memzu_login_next_step', null, $user, $remember, $redirect );
		if ( is_array( $step ) ) {
			wp_send_json_success( array( 'next' => $step ) );
		}

		wp_set_current_user( $user->ID );
		wp_set_auth_cookie( $user->ID, $remember, is_ssl() );
		do_action( 'wp_login', $user->user_login, $user ); // phpcs:ignore WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedHooknameFound -- Core hook after a verified login, as wp_signon() does.

		wp_send_json_success(
			array(
				'message'  => sprintf( /* translators: %s: name */ __( 'Welcome back, %s!', 'memzu-membership' ), $user->first_name ? $user->first_name : $user->display_name ),
				'redirect' => $redirect,
			)
		);
	}

	/**
	 * Where a user should land after logging in.
	 *
	 * @param WP_User $user      User.
	 * @param string  $requested Requested URL.
	 * @return string
	 */
	public static function redirect_for( $user, $requested = '' ) {
		$fallback = memzu_page_url( 'account' );
		if ( $requested ) {
			return wp_validate_redirect( $requested, $fallback );
		}
		/**
		 * Destination for this user before the site-wide one. Empty = none.
		 *
		 * @param string  $url  URL.
		 * @param WP_User $user User.
		 */
		$own = (string) apply_filters( 'memzu_user_login_redirect', '', $user );
		if ( $own ) {
			return wp_validate_redirect( $own, $fallback );
		}
		$global = memzu_get( 'login.redirect' );
		if ( $global ) {
			return wp_validate_redirect( $global, $fallback );
		}
		return user_can( $user, 'edit_posts' ) ? admin_url() : $fallback;
	}

	/**
	 * Logout destination.
	 *
	 * @param string $redirect  Redirect.
	 * @param string $requested Requested.
	 * @return string
	 */
	public static function logout_redirect( $redirect, $requested ) {
		$custom = memzu_get( 'login.logout_redirect' );
		if ( $custom && ! $requested ) {
			return $custom;
		}
		return $redirect;
	}

	/**
	 * Sends visitors of the bare wp-login.php screen to the custom login page.
	 * Logout, password reset links, POSTs and interim logins keep working.
	 */
	public static function replace_wp_login() {
		if ( ! memzu_get( 'login.replace_wp_login' ) || ! absint( memzu_get( 'general.pages.login' ) ) ) {
			return;
		}
		// phpcs:disable WordPress.Security.NonceVerification -- Read-only routing decision.
		$action = isset( $_REQUEST['action'] ) ? sanitize_key( wp_unslash( $_REQUEST['action'] ) ) : 'login';
		if ( 'GET' !== ( isset( $_SERVER['REQUEST_METHOD'] ) ? sanitize_text_field( wp_unslash( $_SERVER['REQUEST_METHOD'] ) ) : 'GET' ) || isset( $_REQUEST['interim-login'] ) ) {
			return;
		}
		$args = array();
		if ( ! empty( $_GET['redirect_to'] ) ) {
			$args['redirect_to'] = esc_url_raw( wp_unslash( $_GET['redirect_to'] ) );
		}
		// phpcs:enable
		$map = array(
			'login'        => 'login',
			'register'     => 'register',
			'lostpassword' => 'login',
		);
		if ( ! isset( $map[ $action ] ) ) {
			return;
		}
		if ( 'lostpassword' === $action ) {
			$args['memzu_action'] = 'lost';
		}
		wp_safe_redirect( memzu_page_url( $map[ $action ], $args ) );
		exit;
	}

	/**
	 * Points login links at the custom page when wp-login is replaced.
	 *
	 * @param string $url      URL.
	 * @param string $redirect Redirect.
	 * @return string
	 */
	public static function filter_login_url( $url, $redirect ) {
		if ( ! memzu_get( 'login.replace_wp_login' ) || ! absint( memzu_get( 'general.pages.login' ) ) || is_admin() ) {
			return $url;
		}
		return memzu_page_url( 'login', $redirect ? array( 'redirect_to' => rawurlencode( $redirect ) ) : array() );
	}

	/**
	 * Registration link.
	 *
	 * @param string $url URL.
	 * @return string
	 */
	public static function filter_register_url( $url ) {
		return absint( memzu_get( 'general.pages.register' ) ) && memzu_get( 'login.replace_wp_login' ) ? memzu_page_url( 'register' ) : $url;
	}

	/**
	 * Lost password link.
	 *
	 * @param string $url      URL.
	 * @param string $redirect Redirect.
	 * @return string
	 */
	public static function filter_lost_url( $url, $redirect ) {
		if ( ! memzu_get( 'login.replace_wp_login' ) || ! absint( memzu_get( 'general.pages.login' ) ) ) {
			return $url;
		}
		return memzu_page_url( 'login', array( 'memzu_action' => 'lost' ) );
	}

	/**
	 * Reset link on our login page.
	 *
	 * @param WP_User $user User.
	 * @param string  $key  Reset key.
	 * @return string
	 */
	public static function reset_url( $user, $key ) {
		return memzu_page_url(
			'login',
			array(
				'memzu_action' => 'reset',
				'key'          => $key,
				'login'        => rawurlencode( $user->user_login ),
			)
		);
	}

	/**
	 * Sends a reset link. Same answer whether or not the account exists.
	 */
	public static function ajax_lost() {
		check_ajax_referer( 'memzu_public', 'nonce' );
		$post  = memzu_posted();
		$guard = Memzu_Registration::guard( $post, 'lost' );
		if ( is_wp_error( $guard ) ) {
			Memzu_Registration::fail( $guard->get_error_message() );
		}
		$login = isset( $post['login'] ) ? sanitize_text_field( $post['login'] ) : '';
		if ( '' === $login ) {
			Memzu_Registration::fail( __( 'Please enter your username or email.', 'memzu-membership' ), array( 'login' => __( 'This field is required.', 'memzu-membership' ) ) );
		}
		$user = is_email( $login ) ? get_user_by( 'email', $login ) : get_user_by( 'login', $login );
		if ( $user && 'bot' !== $guard ) {
			$key = get_password_reset_key( $user );
			if ( ! is_wp_error( $key ) ) {
				Memzu_Emails::send( 'password_reset', $user->ID, array( 'reset_url' => self::reset_url( $user, $key ) ) );
				Memzu_Activity::log( 'security.reset_requested', $user->ID, __( 'Asked for a password reset link', 'memzu-membership' ) );
			}
		}
		wp_send_json_success( array( 'message' => __( 'If an account matches, a reset link is on its way. Check your inbox.', 'memzu-membership' ) ) );
	}

	/**
	 * Saves a new password from a reset link.
	 */
	public static function ajax_reset() {
		check_ajax_referer( 'memzu_public', 'nonce' );
		// phpcs:disable WordPress.Security.ValidatedSanitizedInput.InputNotSanitized -- Passwords are not altered.
		$key   = isset( $_POST['key'] ) ? sanitize_text_field( wp_unslash( $_POST['key'] ) ) : '';
		$login = isset( $_POST['login'] ) ? sanitize_user( wp_unslash( $_POST['login'] ) ) : '';
		$pass  = isset( $_POST['pass1'] ) ? (string) wp_unslash( $_POST['pass1'] ) : '';
		$pass2 = isset( $_POST['pass2'] ) ? (string) wp_unslash( $_POST['pass2'] ) : '';
		// phpcs:enable

		$user = check_password_reset_key( $key, $login );
		if ( is_wp_error( $user ) ) {
			Memzu_Registration::fail( __( 'This reset link has expired. Please ask for a new one.', 'memzu-membership' ) );
		}
		if ( strlen( $pass ) < 8 ) {
			Memzu_Registration::fail( __( 'Use at least 8 characters.', 'memzu-membership' ), array( 'pass1' => __( 'Use at least 8 characters.', 'memzu-membership' ) ) );
		}
		if ( Memzu_Fields::strength( $pass ) < (int) memzu_get( 'registration.min_strength', 2 ) ) {
			Memzu_Registration::fail( __( 'Please choose a stronger password.', 'memzu-membership' ), array( 'pass1' => __( 'Please choose a stronger password.', 'memzu-membership' ) ) );
		}
		if ( $pass !== $pass2 ) {
			Memzu_Registration::fail( __( 'The passwords do not match.', 'memzu-membership' ), array( 'pass2' => __( 'The passwords do not match.', 'memzu-membership' ) ) );
		}

		reset_password( $user, $pass );
		Memzu_Activity::log( 'security.password_reset', $user->ID, __( 'Reset their password', 'memzu-membership' ) );

		wp_send_json_success(
			array(
				'message'  => __( 'Your password was changed. You can log in now.', 'memzu-membership' ),
				'redirect' => memzu_page_url( 'login', array( 'memzu_notice' => 'reset_done' ) ),
			)
		);
	}
}
