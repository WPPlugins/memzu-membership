<?php
/**
 * PayPal Checkout (Orders v2). Members renew a plan that ends from the reminder email.
 *
 * External service: PayPal (https://www.paypal.com). Only contacted when an admin enables PayPal.
 *
 * @package Memzu
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * PayPal gateway.
 */
class Memzu_Gateway_Paypal {

	/**
	 * Label.
	 *
	 * @return string
	 */
	public static function label() {
		return 'PayPal';
	}

	/**
	 * Enabled and configured.
	 *
	 * @return bool
	 */
	public static function is_ready() {
		return (bool) memzu_get( 'payments.paypal.enabled' ) && memzu_get( 'payments.paypal.client_id' ) && memzu_get( 'payments.paypal.secret' ) && self::supports_currency();
	}

	/**
	 * Currencies PayPal accepts.
	 *
	 * @return string[]
	 */
	public static function currencies() {
		return array( 'AUD', 'BRL', 'CAD', 'CNY', 'CZK', 'DKK', 'EUR', 'HKD', 'HUF', 'ILS', 'JPY', 'MYR', 'MXN', 'TWD', 'NZD', 'NOK', 'PHP', 'PLN', 'GBP', 'SGD', 'SEK', 'CHF', 'THB', 'USD' );
	}

	/**
	 * Whether the store currency can be paid with PayPal (others are hidden at checkout).
	 *
	 * @return bool
	 */
	public static function supports_currency() {
		return in_array( strtoupper( (string) memzu_get( 'payments.currency', 'USD' ) ), self::currencies(), true );
	}

	/**
	 * Checks the saved API credentials.
	 *
	 * @return true|WP_Error
	 */
	public static function check() {
		if ( ! memzu_get( 'payments.paypal.client_id' ) || ! memzu_get( 'payments.paypal.secret' ) ) {
			return new WP_Error( 'memzu_paypal', __( 'Add the Client ID and Secret, then save.', 'memzu-membership' ) );
		}
		delete_transient( self::token_key() );
		$token = self::token();
		return is_wp_error( $token ) ? $token : true;
	}

	/**
	 * Cache key of the OAuth token.
	 *
	 * @return string
	 */
	private static function token_key() {
		return 'memzu_pp_token_' . md5( self::base() . memzu_get( 'payments.paypal.client_id' ) . memzu_get( 'payments.paypal.secret' ) );
	}

	/**
	 * Cuts text to a length without breaking multi-byte characters (PayPal rejects invalid UTF-8).
	 *
	 * @param string $text Text.
	 * @param int    $max  Characters.
	 * @return string
	 */
	private static function cut( $text, $max ) {
		return function_exists( 'mb_substr' ) ? mb_substr( $text, 0, $max, 'UTF-8' ) : wp_html_excerpt( $text, $max );
	}

	/**
	 * API base.
	 *
	 * @return string
	 */
	private static function base() {
		return 'live' === memzu_get( 'payments.paypal.mode', 'sandbox' ) ? 'https://api-m.paypal.com' : 'https://api-m.sandbox.paypal.com';
	}

	/**
	 * OAuth token (cached).
	 *
	 * @return string|WP_Error
	 */
	private static function token() {
		$key    = self::token_key();
		$cached = get_transient( $key );
		if ( $cached ) {
			return $cached;
		}
		$response = wp_remote_post(
			self::base() . '/v1/oauth2/token',
			array(
				'timeout' => 20,
				'headers' => array(
					'Authorization' => 'Basic ' . base64_encode( memzu_get( 'payments.paypal.client_id' ) . ':' . memzu_get( 'payments.paypal.secret' ) ), // phpcs:ignore WordPress.PHP.DiscouragedPHPFunctions.obfuscation_base64_encode -- HTTP Basic auth header.
				),
				'body'    => array( 'grant_type' => 'client_credentials' ),
			)
		);
		if ( is_wp_error( $response ) ) {
			return $response;
		}
		$data     = json_decode( wp_remote_retrieve_body( $response ), true );
		if ( empty( $data['access_token'] ) ) {
			return new WP_Error( 'memzu_paypal', __( 'Could not connect to PayPal. Check the API credentials.', 'memzu-membership' ) );
		}
		set_transient( $key, $data['access_token'], max( 60, (int) $data['expires_in'] - 120 ) );
		return $data['access_token'];
	}

	/**
	 * API call.
	 *
	 * @param string $method Method.
	 * @param string $path   Path.
	 * @param array  $body   JSON body.
	 * @return array|WP_Error
	 */
	private static function api( $method, $path, $body = null ) {
		$token = self::token();
		if ( is_wp_error( $token ) ) {
			return $token;
		}
		$args = array(
			'method'  => $method,
			'timeout' => 30,
			'headers' => array(
				'Authorization' => 'Bearer ' . $token,
				'Content-Type'  => 'application/json',
			),
		);
		if ( null !== $body ) {
			$args['body'] = wp_json_encode( $body );
		}
		$response = wp_remote_request( self::base() . $path, $args );
		if ( is_wp_error( $response ) ) {
			return $response;
		}
		$data = json_decode( wp_remote_retrieve_body( $response ), true );
		if ( wp_remote_retrieve_response_code( $response ) >= 400 ) {
			$message = isset( $data['details'][0]['description'] ) ? $data['details'][0]['description'] : ( isset( $data['message'] ) ? $data['message'] : __( 'PayPal could not process the request.', 'memzu-membership' ) );
			return new WP_Error( 'memzu_paypal', $message );
		}
		return is_array( $data ) ? $data : array();
	}

	/**
	 * Creates an order and returns the approval link.
	 *
	 * @param int     $payment_id Payment.
	 * @param array   $plan       Plan.
	 * @param array   $quote      Quote.
	 * @param WP_User $user       User.
	 * @return array|WP_Error
	 */
	public static function start( $payment_id, $plan, $quote, $user ) {
		$currency = memzu_get( 'payments.currency', 'USD' );
		$decimals = in_array( $currency, array( 'JPY', 'HUF', 'TWD' ), true ) ? 0 : 2;
		$order    = self::api(
			'POST',
			'/v2/checkout/orders',
			array(
				'intent'              => 'CAPTURE',
				'purchase_units'      => array(
					array(
						'custom_id'   => (string) $payment_id,
						'invoice_id'  => Memzu_Payments::row( $payment_id )['invoice_number'],
						'description' => self::cut( $plan['name'] . ' — ' . $plan['price_label'], 120 ),
						'amount'      => array(
							'currency_code' => $currency,
							'value'         => number_format( $quote['total'], $decimals, '.', '' ),
						),
					),
				),
				'application_context' => array(
					'brand_name'          => self::cut( wp_specialchars_decode( get_bloginfo( 'name' ), ENT_QUOTES ), 120 ),
					'shipping_preference' => 'NO_SHIPPING',
					'user_action'         => 'PAY_NOW',
					'return_url'          => add_query_arg(
						array(
							'memzu_return' => 'paypal',
							'payment'      => $payment_id,
						),
						memzu_page_url( 'checkout' )
					),
					'cancel_url'          => memzu_page_url(
						'checkout',
						array(
							'plan'            => $plan['slug'],
							'memzu_cancelled' => 1,
						)
					),
				),
			)
		);
		if ( is_wp_error( $order ) ) {
			return $order;
		}
		foreach ( (array) $order['links'] as $link ) {
			if ( 'approve' === $link['rel'] || 'payer-action' === $link['rel'] ) {
				Memzu_Payments::update( $payment_id, array( 'gateway_txn_id' => sanitize_text_field( $order['id'] ) ) );
				return array( 'redirect' => esc_url_raw( $link['href'] ) );
			}
		}
		return new WP_Error( 'memzu_paypal', __( 'PayPal did not return a payment link.', 'memzu-membership' ) );
	}

	/**
	 * Captures an approved order.
	 *
	 * @param int    $payment_id Payment.
	 * @param string $order_id   Order (token).
	 * @return bool
	 */
	public static function capture( $payment_id, $order_id ) {
		$row = Memzu_Payments::row( $payment_id );
		if ( ! $row || $row['gateway_txn_id'] !== $order_id ) {
			return 'completed' === ( $row ? $row['status'] : '' );
		}
		$result = self::api( 'POST', '/v2/checkout/orders/' . rawurlencode( $order_id ) . '/capture', new stdClass() );
		if ( is_wp_error( $result ) || 'COMPLETED' !== ( isset( $result['status'] ) ? $result['status'] : '' ) ) {
			Memzu_Payments::fail( $payment_id, is_wp_error( $result ) ? $result->get_error_message() : '' );
			return false;
		}
		$capture = isset( $result['purchase_units'][0]['payments']['captures'][0]['id'] ) ? $result['purchase_units'][0]['payments']['captures'][0]['id'] : $order_id;
		return Memzu_Payments::complete( $payment_id, $capture );
	}

	/**
	 * Refunds a capture.
	 *
	 * @param array $row Payment row.
	 * @return true|WP_Error
	 */
	public static function refund( $row ) {
		$result = self::api( 'POST', '/v2/payments/captures/' . rawurlencode( $row['gateway_txn_id'] ) . '/refund', new stdClass() );
		return is_wp_error( $result ) ? $result : true;
	}
}
