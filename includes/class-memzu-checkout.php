<?php
/**
 * Checkout page: plan summary, gateway hand-off and return handling.
 *
 * @package Memzu
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Checkout.
 */
class Memzu_Checkout {

	/**
	 * Hooks.
	 */
	public static function init() {
		add_action( 'wp_ajax_memzu_pay', array( __CLASS__, 'ajax_pay' ) );
		add_action( 'template_redirect', array( __CLASS__, 'handle_return' ) );
	}

	/**
	 * Starts a payment (logged-in members only).
	 */
	public static function ajax_pay() {
		check_ajax_referer( 'memzu_checkout', 'nonce' );
		$user = wp_get_current_user();
		if ( ! $user->exists() ) {
			Memzu_Registration::fail( __( 'Please log in first.', 'memzu-membership' ), array(), 401 );
		}
		if ( memzu_rate_limited( 'pay_' . $user->ID, 15, 10 * MINUTE_IN_SECONDS ) ) {
			Memzu_Registration::fail( __( 'Too many tries. Please wait a few minutes.', 'memzu-membership' ) );
		}

		$plan     = Memzu_Plans::get( isset( $_POST['plan'] ) ? absint( $_POST['plan'] ) : 0 );
		$gateway  = isset( $_POST['gateway'] ) ? sanitize_key( wp_unslash( $_POST['gateway'] ) ) : '';
		$renew_id = isset( $_POST['renew'] ) ? absint( $_POST['renew'] ) : 0;
		$terms    = ! empty( $_POST['terms'] );

		if ( ! Memzu_Plans::sellable( $plan ) ) {
			Memzu_Registration::fail( __( 'This plan is not available.', 'memzu-membership' ) );
		}
		if ( memzu_get( 'payments.terms_text' ) && ! $terms ) {
			Memzu_Registration::fail( __( 'Please accept the terms to continue.', 'memzu-membership' ), array( 'terms' => __( 'Required', 'memzu-membership' ) ) );
		}

		$renewal = null;
		if ( $renew_id ) {
			$renewal = Memzu_Memberships::get( $renew_id );
			if ( ! $renewal || $renewal['user_id'] !== $user->ID || $renewal['plan_id'] !== $plan['id'] ) {
				$renewal = null;
			}
		}

		$quote = Memzu_Payments::quote(
			$plan,
			array(
				'user_id' => $user->ID,
				'renew'   => (bool) $renewal,
				'request' => memzu_posted(),
			)
		);
		if ( is_wp_error( $quote ) ) {
			Memzu_Registration::fail( $quote->get_error_message(), array( $quote->get_error_code() => $quote->get_error_message() ) );
		}

		/**
		 * Whether a gateway must run even when nothing is due today.
		 *
		 * @param bool       $needed  Needed.
		 * @param string     $gateway Gateway id.
		 * @param array      $plan    Plan.
		 * @param array      $quote   Quote.
		 * @param array|null $renewal Membership being renewed.
		 */
		$gateway_needed = (bool) apply_filters( 'memzu_gateway_needed_for_free_total', false, $gateway, $plan, $quote, $renewal );
		if ( $quote['total'] <= 0 && ! $gateway_needed ) {
			if ( Memzu_Plans::is_free( $plan ) && ! $renewal ) {
				foreach ( Memzu_Memberships::for_user( $user->ID ) as $m ) {
					if ( $m['plan_id'] === $plan['id'] && $m['has_access'] ) {
						Memzu_Registration::fail( __( 'You already have this plan.', 'memzu-membership' ) );
					}
				}
			}
			$membership_id = $renewal ? $renewal['id'] : Memzu_Memberships::create( $user->ID, $plan['id'], 'pending', array( 'gateway' => 'free' ) );
			$payment_id    = Memzu_Payments::create(
				array(
					'user_id'       => $user->ID,
					'plan_id'       => $plan['id'],
					'membership_id' => $membership_id,
					'gateway'       => Memzu_Plans::is_free( $plan ) ? 'free' : ( $gateway ? $gateway : 'free' ),
					'quote'         => $quote,
					'kind'          => $renewal ? 'renewal' : 'initial',
					'meta'          => self::payment_meta( $quote ),
				)
			);
			Memzu_Payments::complete( $payment_id, '' );
			wp_send_json_success( array( 'redirect' => self::done_url( $payment_id ) ) );
		}

		$gateways = Memzu_Payments::gateways();
		if ( ! isset( $gateways[ $gateway ] ) || ! $gateways[ $gateway ]::is_ready() ) {
			Memzu_Registration::fail( __( 'Please choose a payment method.', 'memzu-membership' ) );
		}

		$membership_id = $renewal ? $renewal['id'] : Memzu_Memberships::create( $user->ID, $plan['id'], 'pending', array( 'gateway' => $gateway ) );
		$payment_id    = Memzu_Payments::create(
			array(
				'user_id'       => $user->ID,
				'plan_id'       => $plan['id'],
				'membership_id' => $membership_id,
				'gateway'       => $gateway,
				'quote'         => $quote,
				'kind'          => $renewal ? 'renewal' : 'initial',
				'meta'          => self::payment_meta( $quote ),
			)
		);

		$class  = $gateways[ $gateway ];
		$result = $class::start( $payment_id, $plan, $quote, $user );
		if ( is_wp_error( $result ) ) {
			Memzu_Payments::fail( $payment_id, $result->get_error_message() );
			Memzu_Registration::fail( $result->get_error_message() );
		}
		wp_send_json_success( $result );
	}

	/**
	 * Details stored with a payment.
	 *
	 * @param array $quote Quote.
	 * @return array
	 */
	private static function payment_meta( $quote ) {
		/**
		 * Details stored with a new payment.
		 *
		 * @param array $meta  Meta.
		 * @param array $quote Quote.
		 */
		return (array) apply_filters( 'memzu_payment_meta', array(), $quote );
	}

	/**
	 * Quote shown when the checkout page loads.
	 *
	 * @param array $plan    Plan.
	 * @param int   $user_id User.
	 * @param bool  $renew   Renewal.
	 * @return array
	 */
	private static function display_quote( $plan, $user_id, $renew ) {
		$quote = Memzu_Payments::quote(
			$plan,
			array(
				'user_id' => $user_id,
				'renew'   => $renew,
			)
		);
		return is_wp_error( $quote ) ? Memzu_Payments::quote( $plan, array( 'renew' => $renew ) ) : $quote;
	}

	/**
	 * URL of the thank-you state.
	 *
	 * @param int $payment_id Payment.
	 * @return string
	 */
	public static function done_url( $payment_id ) {
		return memzu_page_url(
			'checkout',
			array(
				'memzu_done' => $payment_id,
				'_mzk'       => substr( wp_hash( 'memzu_done|' . $payment_id ), 0, 12 ),
			)
		);
	}

	/**
	 * Handles visitors coming back from a gateway.
	 */
	public static function handle_return() {
		// phpcs:disable WordPress.Security.NonceVerification.Recommended -- Gateway returns; ownership and gateway state are verified instead.
		if ( empty( $_GET['memzu_return'] ) || empty( $_GET['payment'] ) ) {
			return;
		}
		$gateway    = sanitize_key( wp_unslash( $_GET['memzu_return'] ) );
		$payment_id = absint( $_GET['payment'] );
		$row        = Memzu_Payments::row( $payment_id );
		if ( ! $row || ! is_user_logged_in() || (int) $row['user_id'] !== get_current_user_id() ) {
			return;
		}
		if ( 'paypal' === $gateway && ! empty( $_GET['token'] ) ) {
			Memzu_Gateway_Paypal::capture( $payment_id, sanitize_text_field( wp_unslash( $_GET['token'] ) ) );
		}
		/**
		 * A visitor came back from a gateway for their own payment.
		 *
		 * @param string $gateway    Gateway id.
		 * @param int    $payment_id Payment.
		 */
		do_action( 'memzu_gateway_return', $gateway, $payment_id );
		// phpcs:enable
		wp_safe_redirect( self::done_url( $payment_id ) );
		exit;
	}

	/**
	 * Renders the checkout shortcode.
	 *
	 * @param array $atts Attributes.
	 * @return string
	 */
	public static function render( $atts = array() ) {
		// phpcs:disable WordPress.Security.NonceVerification.Recommended -- Display only.
		if ( ! empty( $_GET['memzu_done'] ) ) {
			$payment_id = absint( $_GET['memzu_done'] );
			$key        = isset( $_GET['_mzk'] ) ? sanitize_text_field( wp_unslash( $_GET['_mzk'] ) ) : '';
			$row        = Memzu_Payments::row( $payment_id );
			if ( $row && hash_equals( substr( wp_hash( 'memzu_done|' . $payment_id ), 0, 12 ), $key ) && (int) $row['user_id'] === get_current_user_id() ) {
				$plan = Memzu_Plans::get( $row['plan_id'] );
				return memzu_template(
					'checkout-done',
					array(
						'payment' => Memzu_Payments::format( $row ),
						'plan'    => $plan,
					)
				);
			}
		}

		$ref   = isset( $_GET['plan'] ) ? sanitize_text_field( wp_unslash( $_GET['plan'] ) ) : ( isset( $atts['plan'] ) ? $atts['plan'] : '' );
		$renew = isset( $_GET['renew'] ) ? absint( $_GET['renew'] ) : 0;
		$cancelled = ! empty( $_GET['memzu_cancelled'] );
		// phpcs:enable

		$plan = $ref ? Memzu_Plans::find( $ref ) : null;
		if ( ! Memzu_Plans::sellable( $plan ) ) {
			return Memzu_Frontend::plans_shortcode( array( 'heading' => __( 'Choose your plan', 'memzu-membership' ) ) );
		}

		$user_id = get_current_user_id();
		$renewal = $renew && $user_id ? Memzu_Memberships::get( $renew ) : null;
		if ( $renewal && ( $renewal['user_id'] !== $user_id || $renewal['plan_id'] !== $plan['id'] ) ) {
			$renewal = null;
		}

		$current = null;
		foreach ( $user_id ? Memzu_Memberships::for_user( $user_id ) : array() as $m ) {
			if ( $m['has_access'] ) {
				$current = $m;
				break;
			}
		}

		return memzu_template(
			'checkout',
			array(
				'plan'      => $plan,
				'quote'     => self::display_quote( $plan, $user_id, (bool) $renewal ),
				'gateways'  => Memzu_Payments::enabled_gateways(),
				'renewal'   => $renewal,
				'current'   => $current,
				'cancelled' => $cancelled,
			)
		);
	}
}
