<?php
/**
 * Payments, quotes, invoices and revenue numbers.
 *
 * @package Memzu
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Payments.
 */
class Memzu_Payments {

	/**
	 * Hooks.
	 */
	public static function init() {
		add_action( 'template_redirect', array( __CLASS__, 'maybe_invoice' ) );
	}

	/**
	 * Gateways keyed by id.
	 *
	 * @return array
	 */
	public static function gateways() {
		/**
		 * Payment gateways: id => class with label(), is_ready(), start() and optionally refund().
		 *
		 * @param array $gateways Gateways.
		 */
		return (array) apply_filters( 'memzu_gateways', array( 'paypal' => 'Memzu_Gateway_Paypal' ) );
	}

	/**
	 * Gateways that are switched on and configured.
	 *
	 * @return array id => label
	 */
	public static function enabled_gateways() {
		$out = array();
		foreach ( self::gateways() as $id => $class ) {
			if ( $class::is_ready() ) {
				$out[ $id ] = $class::label();
			}
		}
		return $out;
	}

	/**
	 * Status labels.
	 *
	 * @return array
	 */
	public static function statuses() {
		return array(
			'pending'   => __( 'Pending', 'memzu-membership' ),
			'completed' => __( 'Paid', 'memzu-membership' ),
			'failed'    => __( 'Failed', 'memzu-membership' ),
			'refunded'  => __( 'Refunded', 'memzu-membership' ),
			'cancelled' => __( 'Cancelled', 'memzu-membership' ),
		);
	}

	/**
	 * Price breakdown for a plan.
	 *
	 * @param array $plan    Plan.
	 * @param array $args    user_id, renew (renewal), request (checkout data, for extensions).
	 * @return array
	 */
	public static function quote( $plan, $args = array() ) {
		$args      = wp_parse_args(
			$args,
			array(
				'user_id' => 0,
				'renew'   => false,
				'request' => array(),
			)
		);
		$price = round( (float) $plan['price'], 2 );
		$quote = array(
			'price'    => $price,
			'subtotal' => $price,
			'total'    => $price,
			'button'   => '',
			'note'     => '',
		);

		/**
		 * Adjusts the price breakdown. May return a WP_Error to stop checkout.
		 *
		 * @param array $quote Quote.
		 * @param array $plan  Plan.
		 * @param array $args  user_id, renew, request.
		 */
		$quote = apply_filters( 'memzu_quote', $quote, $plan, $args );
		if ( is_wp_error( $quote ) ) {
			return $quote;
		}
		$quote['labels'] = array(
			'subtotal' => memzu_price( $quote['subtotal'] ),
			'total'    => memzu_price( $quote['total'] ),
		);
		/**
		 * Labels of the price breakdown shown at checkout.
		 *
		 * @param array $labels Key => text.
		 * @param array $quote  Quote.
		 * @param array $plan   Plan.
		 */
		$quote['labels'] = (array) apply_filters( 'memzu_quote_labels', $quote['labels'], $quote, $plan );
		return $quote;
	}

	/**
	 * Creates a pending payment.
	 *
	 * @param array $data user_id, plan_id, membership_id, gateway, quote, kind, meta.
	 * @return int
	 */
	public static function create( $data ) {
		global $wpdb;
		$quote = $data['quote'];
		$row   = array(
			'user_id'       => absint( $data['user_id'] ),
			'plan_id'       => absint( $data['plan_id'] ),
			'membership_id' => absint( $data['membership_id'] ),
			'amount'        => $quote['total'],
			'subtotal'      => $quote['subtotal'],
			'currency'      => memzu_get( 'payments.currency', 'USD' ),
			'status'        => 'pending',
			'gateway'       => sanitize_key( $data['gateway'] ),
			'kind'          => isset( $data['kind'] ) ? sanitize_key( $data['kind'] ) : 'initial',
			'meta'          => wp_json_encode( isset( $data['meta'] ) ? $data['meta'] : array() ),
			'created_at'    => memzu_now(),
		);
		/**
		 * Payment columns about to be saved; add-ons add their own.
		 *
		 * @param array $row   Columns.
		 * @param array $quote Quote.
		 * @param array $data  Payment data.
		 */
		$row = (array) apply_filters( 'memzu_payment_row', $row, $quote, $data );
		// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery -- Custom table.
		$wpdb->insert( memzu_table( 'payments' ), $row );
		$id = (int) $wpdb->insert_id;
		self::update( $id, array( 'invoice_number' => memzu_get( 'payments.invoice_prefix', 'MZ-' ) . str_pad( (string) $id, 5, '0', STR_PAD_LEFT ) ) );
		return $id;
	}

	/**
	 * Updates columns.
	 *
	 * @param int   $id   Payment.
	 * @param array $data Columns.
	 */
	public static function update( $id, $data ) {
		global $wpdb;
		// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching -- Custom table.
		$wpdb->update( memzu_table( 'payments' ), $data, array( 'id' => absint( $id ) ) );
	}

	/**
	 * Raw row.
	 *
	 * @param int $id Payment.
	 * @return array|null
	 */
	public static function row( $id ) {
		global $wpdb;
		$table = memzu_table( 'payments' );
		// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching, WordPress.DB.PreparedSQL.InterpolatedNotPrepared -- Internal table.
		$row = $wpdb->get_row( $wpdb->prepare( "SELECT * FROM %i WHERE id = %d", $table, $id ), ARRAY_A );
		return $row ? $row : null;
	}

	/**
	 * Finds a payment by gateway transaction id.
	 *
	 * @param string $txn Transaction id.
	 * @return array|null
	 */
	public static function by_txn( $txn ) {
		global $wpdb;
		$table = memzu_table( 'payments' );
		// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching, WordPress.DB.PreparedSQL.InterpolatedNotPrepared -- Internal table.
		$row = $wpdb->get_row( $wpdb->prepare( "SELECT * FROM %i WHERE gateway_txn_id = %s", $table, $txn ), ARRAY_A );
		return $row ? $row : null;
	}

	/**
	 * Shapes a row.
	 *
	 * @param array $row Row.
	 * @return array
	 */
	public static function format( $row ) {
		$user = get_userdata( $row['user_id'] );
		$plan = Memzu_Plans::get( $row['plan_id'] );
		$meta   = json_decode( (string) $row['meta'], true );
		$p      = array(
			'id'             => (int) $row['id'],
			'invoice'        => $row['invoice_number'],
			'user'           => $user ? array(
				'id'     => $user->ID,
				'name'   => $user->display_name,
				'email'  => $user->user_email,
				'avatar' => get_avatar_url( $user->ID, array( 'size' => 64 ) ),
			) : null,
			'plan'           => $plan ? array(
				'id'    => $plan['id'],
				'name'  => $plan['name'],
				'color' => $plan['color'],
			) : null,
			'membership_id'  => (int) $row['membership_id'],
			'amount'         => (float) $row['amount'],
			'amount_label'   => memzu_price( $row['amount'], $row['currency'] ),
			'subtotal'       => (float) $row['subtotal'],
			'currency'       => $row['currency'],
			'status'         => $row['status'],
			'gateway'        => $row['gateway'],
			'gateway_label'  => self::gateway_label( $row['gateway'] ),
			'txn'            => $row['gateway_txn_id'],
			'kind'           => $row['kind'],
			'created_at'     => mysql_to_rfc3339( $row['created_at'] ) . 'Z',
			'paid_at'        => $row['paid_at'] ? mysql_to_rfc3339( $row['paid_at'] ) . 'Z' : '',
			'invoice_url'    => self::invoice_url( (int) $row['id'] ),
			'note'           => is_array( $meta ) && isset( $meta['note'] ) ? $meta['note'] : '',
			'rows'           => array(),
		);
		/**
		 * A payment as the rest of Memzu sees it. 'rows' holds extra invoice lines: array( label, amount text ).
		 *
		 * @param array $p   Payment.
		 * @param array $row Database row.
		 */
		return (array) apply_filters( 'memzu_payment', $p, $row );
	}

	/**
	 * Payment methods settled outside the website (no provider to refund through, never auto-cancelled).
	 *
	 * @return string[]
	 */
	public static function offline_gateways() {
		/**
		 * Payment methods settled outside the website.
		 *
		 * @param string[] $ids Gateway ids.
		 */
		return array_values( array_map( 'sanitize_key', (array) apply_filters( 'memzu_offline_gateways', array( 'manual', 'free' ) ) ) );
	}

	/**
	 * Gateway label.
	 *
	 * @param string $id Gateway.
	 * @return string
	 */
	public static function gateway_label( $id ) {
		$labels = array(
			'paypal' => 'PayPal',
			'manual' => __( 'Manual', 'memzu-membership' ),
			'free'   => __( 'Free', 'memzu-membership' ),
		);
		/**
		 * Names of payment methods.
		 *
		 * @param array $labels Id => name.
		 */
		$labels = (array) apply_filters( 'memzu_gateway_labels', $labels );
		return isset( $labels[ $id ] ) ? $labels[ $id ] : ucfirst( (string) $id );
	}

	/**
	 * Marks a payment paid and activates the membership. Safe to call twice.
	 *
	 * @param int    $id  Payment.
	 * @param string $txn Gateway transaction id.
	 * @param array  $args subscription_id, expires_at.
	 * @return bool
	 */
	public static function complete( $id, $txn = '', $args = array() ) {
		$row = self::row( $id );
		if ( ! $row ) {
			return false;
		}
		if ( 'completed' === $row['status'] ) {
			return true;
		}

		delete_transient( 'memzu_queue_count' );
		self::update(
			$id,
			array(
				'status'         => 'completed',
				'paid_at'        => memzu_now(),
				'gateway_txn_id' => $txn ? sanitize_text_field( $txn ) : $row['gateway_txn_id'],
			)
		);

		$meta = json_decode( (string) $row['meta'], true );
		$meta = is_array( $meta ) ? $meta : array();

		if ( $row['membership_id'] ) {
			if ( ! empty( $args['subscription_id'] ) ) {
				Memzu_Memberships::update( (int) $row['membership_id'], array( 'gateway_subscription_id' => sanitize_text_field( $args['subscription_id'] ), 'gateway' => $row['gateway'] ) );
			} else {
				Memzu_Memberships::update( (int) $row['membership_id'], array( 'gateway' => $row['gateway'] ) );
			}
			Memzu_Memberships::activate(
				(int) $row['membership_id'],
				array(
					'meta'       => $meta,
					'renew'      => 'renewal' === $row['kind'],
					'expires_at' => isset( $args['expires_at'] ) ? $args['expires_at'] : false,
				)
			);
		}

		$plan = Memzu_Plans::get( $row['plan_id'] );
		$vars = array(
			'plan_name'      => $plan ? $plan['name'] : '',
			'amount'         => memzu_price( $row['amount'], $row['currency'] ),
			'invoice_number' => $row['invoice_number'],
			'invoice_url'    => self::invoice_url( (int) $id ),
			'gateway'        => self::gateway_label( $row['gateway'] ),
		);
		if ( (float) $row['amount'] > 0 ) {
			Memzu_Emails::send( 'payment_receipt', (int) $row['user_id'], $vars );
			Memzu_Emails::send( 'admin_new_payment', (int) $row['user_id'], $vars );
		}
		Memzu_Activity::log( 'payment.completed', (int) $row['user_id'], sprintf( /* translators: 1: amount, 2: plan */ __( 'Paid %1$s for %2$s', 'memzu-membership' ), $vars['amount'], $vars['plan_name'] ), array( 'payment' => (int) $id ) );
		do_action( 'memzu_payment_completed', (int) $id, $row );
		return true;
	}

	/**
	 * Marks a payment failed.
	 *
	 * @param int    $id     Payment.
	 * @param string $reason Reason.
	 */
	public static function fail( $id, $reason = '' ) {
		$row = self::row( $id );
		if ( ! $row || 'completed' === $row['status'] ) {
			return;
		}
		self::update( $id, array( 'status' => 'failed' ) );
		Memzu_Activity::log( 'payment.failed', (int) $row['user_id'], trim( __( 'Payment failed', 'memzu-membership' ) . ( $reason ? ': ' . $reason : '' ) ), array( 'payment' => (int) $id ) );
	}

	/**
	 * Refunds through the gateway when possible and ends access.
	 *
	 * @param int  $id         Payment.
	 * @param bool $end_access End the membership.
	 * @return true|WP_Error
	 */
	public static function refund( $id, $end_access = true ) {
		$row = self::row( $id );
		if ( ! $row || 'completed' !== $row['status'] ) {
			return new WP_Error( 'memzu_refund', __( 'Only paid payments can be refunded.', 'memzu-membership' ) );
		}
		$gateways = self::gateways();
		if ( isset( $gateways[ $row['gateway'] ] ) && method_exists( $gateways[ $row['gateway'] ], 'refund' ) && $row['gateway_txn_id'] ) {
			$result = call_user_func( array( $gateways[ $row['gateway'] ], 'refund' ), $row );
			if ( is_wp_error( $result ) ) {
				return $result;
			}
		}
		self::update( $id, array( 'status' => 'refunded' ) );
		if ( $end_access && $row['membership_id'] ) {
			Memzu_Memberships::cancel( (int) $row['membership_id'], true, false );
		}
		Memzu_Activity::log( 'payment.refunded', (int) $row['user_id'], sprintf( /* translators: %s: amount */ __( 'Refunded %s', 'memzu-membership' ), memzu_price( $row['amount'], $row['currency'] ) ), array( 'payment' => (int) $id ) );
		return true;
	}

	/**
	 * Admin listing with filters.
	 *
	 * @param array $args status, gateway, user_id, search, page, per_page.
	 * @return array { items, total, sums }
	 */
	public static function query( $args = array() ) {
		global $wpdb;
		$table    = memzu_table( 'payments' );
		$where    = array( '1=1' );
		$params   = array();
		$per_page = isset( $args['per_page'] ) ? min( 100, max( 1, absint( $args['per_page'] ) ) ) : 20;
		$page     = isset( $args['page'] ) ? max( 1, absint( $args['page'] ) ) : 1;

		if ( ! empty( $args['status'] ) ) {
			$where[]  = 'status = %s';
			$params[] = sanitize_key( $args['status'] );
		}
		if ( ! empty( $args['gateway'] ) ) {
			$where[]  = 'gateway = %s';
			$params[] = sanitize_key( $args['gateway'] );
		}
		if ( ! empty( $args['user_id'] ) ) {
			$where[]  = 'user_id = %d';
			$params[] = absint( $args['user_id'] );
		}
		if ( ! empty( $args['search'] ) ) {
			$like     = '%' . $wpdb->esc_like( sanitize_text_field( $args['search'] ) ) . '%';
			$users    = get_users(
				array(
					'search'         => '*' . sanitize_text_field( $args['search'] ) . '*',
					'search_columns' => array( 'user_login', 'user_email', 'display_name' ),
					'fields'         => 'ID',
					'number'         => 200,
				)
			);
			$users    = array_map( 'absint', $users );
			$in       = $users ? ' OR user_id IN (' . implode( ',', $users ) . ')' : '';
			$where[]  = '(invoice_number LIKE %s OR gateway_txn_id LIKE %s' . $in . ')';
			$params[] = $like;
			$params[] = $like;
		}
		$where_sql = implode( ' AND ', $where );

		// $where_sql holds only fixed conditions with placeholders (and integer user IDs); the table and every value go through prepare().
		// phpcs:disable WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching, WordPress.DB.PreparedSQL.InterpolatedNotPrepared, WordPress.DB.PreparedSQLPlaceholders.ReplacementsWrongNumber, PluginCheck.Security.DirectDB.UnescapedDBParameter
		$total = (int) $wpdb->get_var( $wpdb->prepare( "SELECT COUNT(*) FROM %i WHERE {$where_sql}", array_merge( array( $table ), $params ) ) );
		$rows  = $wpdb->get_results( $wpdb->prepare( "SELECT * FROM %i WHERE {$where_sql} ORDER BY id DESC LIMIT %d OFFSET %d", array_merge( array( $table ), $params, array( $per_page, ( $page - 1 ) * $per_page ) ) ), ARRAY_A );
		$sums      = $wpdb->get_results( $wpdb->prepare( "SELECT status, COUNT(*) c, SUM(amount) s FROM %i GROUP BY status", $table ), ARRAY_A );
		// phpcs:enable

		$summary = array();
		foreach ( (array) $sums as $sum ) {
			$summary[ $sum['status'] ] = array(
				'count' => (int) $sum['c'],
				'sum'   => (float) $sum['s'],
				'label' => memzu_price( $sum['s'] ),
			);
		}

		return array(
			'items' => array_map( array( __CLASS__, 'format' ), (array) $rows ),
			'total' => $total,
			'sums'  => $summary,
		);
	}

	/**
	 * Daily revenue and signups for the dashboard chart.
	 *
	 * @param int $days Days back.
	 * @return array
	 */
	public static function series( $days = 30 ) {
		global $wpdb;
		$pays  = memzu_table( 'payments' );
		$since = gmdate( 'Y-m-d 00:00:00', time() - ( $days - 1 ) * DAY_IN_SECONDS );

		// phpcs:disable WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching, WordPress.DB.PreparedSQL.InterpolatedNotPrepared -- Internal tables.
		$revenue = $wpdb->get_results( $wpdb->prepare( "SELECT DATE(paid_at) d, SUM(amount) s FROM %i WHERE status = 'completed' AND paid_at >= %s GROUP BY DATE(paid_at)", $pays, $since ), ARRAY_A );
		$signups = $wpdb->get_results( $wpdb->prepare( "SELECT DATE(user_registered) d, COUNT(*) c FROM {$wpdb->users} WHERE user_registered >= %s GROUP BY DATE(user_registered)", $since ), ARRAY_A );
		// phpcs:enable

		$rev_map = wp_list_pluck( (array) $revenue, 's', 'd' );
		$sig_map = wp_list_pluck( (array) $signups, 'c', 'd' );
		$out     = array();
		for ( $i = $days - 1; $i >= 0; $i-- ) {
			$day   = gmdate( 'Y-m-d', time() - $i * DAY_IN_SECONDS );
			$out[] = array(
				'day'     => $day,
				'revenue' => isset( $rev_map[ $day ] ) ? (float) $rev_map[ $day ] : 0,
				'signups' => isset( $sig_map[ $day ] ) ? (int) $sig_map[ $day ] : 0,
			);
		}
		return $out;
	}

	/**
	 * Invoice link (nonce-protected; owner or manager only).
	 *
	 * @param int $id Payment.
	 * @return string
	 */
	public static function invoice_url( $id ) {
		return wp_nonce_url( add_query_arg( 'memzu_invoice', absint( $id ), home_url( '/' ) ), 'memzu_invoice_' . absint( $id ) );
	}

	/**
	 * Prints a printable invoice.
	 */
	public static function maybe_invoice() {
		if ( empty( $_GET['memzu_invoice'] ) ) { // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- Checked below.
			return;
		}
		$id = absint( $_GET['memzu_invoice'] ); // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- Checked below.
		if ( ! is_user_logged_in() ) {
			auth_redirect();
		}
		if ( ! isset( $_GET['_wpnonce'] ) || ! wp_verify_nonce( sanitize_text_field( wp_unslash( $_GET['_wpnonce'] ) ), 'memzu_invoice_' . $id ) ) {
			wp_die( esc_html__( 'This invoice link has expired. Open it again from your account.', 'memzu-membership' ), '', array( 'response' => 403 ) );
		}
		$row = self::row( $id );
		// The member who paid, or a Memzu manager who may also see the site's users.
		if ( ! $row || ( (int) $row['user_id'] !== get_current_user_id() && ! ( memzu_can_manage() && current_user_can( 'list_users' ) ) ) ) {
			wp_die( esc_html__( 'You cannot view this invoice.', 'memzu-membership' ), '', array( 'response' => 403 ) );
		}
		echo memzu_template( 'invoice', array( 'payment' => self::format( $row ) ) ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Template escapes its own output.
		exit;
	}
}
