<?php
/**
 * WordPress privacy tools integration (export / erase) and policy text.
 *
 * @package Memzu
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Privacy.
 */
class Memzu_Privacy {

	/**
	 * Hooks.
	 */
	public static function init() {
		add_filter( 'wp_privacy_personal_data_exporters', array( __CLASS__, 'register_exporter' ) );
		add_filter( 'wp_privacy_personal_data_erasers', array( __CLASS__, 'register_eraser' ) );
		add_action( 'admin_init', array( __CLASS__, 'policy_text' ) );
	}

	/**
	 * Exporter.
	 *
	 * @param array $exporters Exporters.
	 * @return array
	 */
	public static function register_exporter( $exporters ) {
		$exporters['memzu'] = array(
			'exporter_friendly_name' => __( 'Memzu membership data', 'memzu-membership' ),
			'callback'               => array( __CLASS__, 'export' ),
		);
		return $exporters;
	}

	/**
	 * Eraser.
	 *
	 * @param array $erasers Erasers.
	 * @return array
	 */
	public static function register_eraser( $erasers ) {
		$erasers['memzu'] = array(
			'eraser_friendly_name' => __( 'Memzu membership data', 'memzu-membership' ),
			'callback'             => array( __CLASS__, 'erase' ),
		);
		return $erasers;
	}

	/**
	 * Exports profile fields, memberships and payments.
	 *
	 * @param string $email Email.
	 * @return array
	 */
	public static function export( $email ) {
		$user = get_user_by( 'email', $email );
		$data = array();
		if ( ! $user ) {
			return array(
				'data' => array(),
				'done' => true,
			);
		}
		$profile = array();
		foreach ( Memzu_Fields::profile_fields() as $name => $field ) {
			$value = get_user_meta( $user->ID, Memzu_Fields::meta_key( $name ), true );
			if ( '' !== $value && array() !== $value ) {
				$profile[] = array(
					'name'  => $field['label'],
					'value' => Memzu_Fields::display( $field, $value ),
				);
			}
		}
		if ( $profile ) {
			$data[] = array(
				'group_id'    => 'memzu-profile',
				'group_label' => __( 'Member profile', 'memzu-membership' ),
				'item_id'     => 'memzu-profile-' . $user->ID,
				'data'        => $profile,
			);
		}
		foreach ( Memzu_Memberships::for_user( $user->ID ) as $m ) {
			$data[] = array(
				'group_id'    => 'memzu-memberships',
				'group_label' => __( 'Memberships', 'memzu-membership' ),
				'item_id'     => 'memzu-membership-' . $m['id'],
				'data'        => array(
					array( 'name' => __( 'Plan', 'memzu-membership' ), 'value' => $m['plan_name'] ),
					array( 'name' => __( 'Status', 'memzu-membership' ), 'value' => $m['status'] ),
					array( 'name' => __( 'Started', 'memzu-membership' ), 'value' => (string) $m['started_raw'] ),
					array( 'name' => __( 'Ends', 'memzu-membership' ), 'value' => (string) $m['expires_raw'] ),
				),
			);
		}
		$payments = Memzu_Payments::query( array( 'user_id' => $user->ID, 'per_page' => 100 ) );
		foreach ( $payments['items'] as $p ) {
			$data[] = array(
				'group_id'    => 'memzu-payments',
				'group_label' => __( 'Payments', 'memzu-membership' ),
				'item_id'     => 'memzu-payment-' . $p['id'],
				'data'        => array(
					array( 'name' => __( 'Invoice', 'memzu-membership' ), 'value' => $p['invoice'] ),
					array( 'name' => __( 'Amount', 'memzu-membership' ), 'value' => $p['amount_label'] ),
					array( 'name' => __( 'Status', 'memzu-membership' ), 'value' => $p['status'] ),
					array( 'name' => __( 'Date', 'memzu-membership' ), 'value' => $p['created_at'] ),
				),
			);
		}
		return array(
			'data' => $data,
			'done' => true,
		);
	}

	/**
	 * Erases profile fields and the activity log. Payments are kept for accounting, detached from personal data.
	 *
	 * @param string $email Email.
	 * @return array
	 */
	public static function erase( $email ) {
		global $wpdb;
		$user    = get_user_by( 'email', $email );
		$removed = false;
		if ( $user ) {
			foreach ( Memzu_Fields::profile_fields() as $name => $field ) {
				if ( delete_user_meta( $user->ID, Memzu_Fields::meta_key( $name ) ) ) {
					$removed = true;
				}
			}
			$avatar = (int) get_user_meta( $user->ID, 'memzu_avatar', true );
			if ( $avatar ) {
				wp_delete_attachment( $avatar, true );
				delete_user_meta( $user->ID, 'memzu_avatar' );
				$removed = true;
			}
			// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching -- Custom table.
			$wpdb->delete( memzu_table( 'activity' ), array( 'user_id' => $user->ID ) );
			delete_user_meta( $user->ID, 'memzu_delete_requested' );
		}
		return array(
			'items_removed'  => $removed,
			'items_retained' => (bool) $user,
			'messages'       => $user ? array( __( 'Payment records are kept for tax and accounting.', 'memzu-membership' ) ) : array(),
			'done'           => true,
		);
	}

	/**
	 * Suggested privacy policy text.
	 */
	public static function policy_text() {
		if ( ! function_exists( 'wp_add_privacy_policy_content' ) ) {
			return;
		}
		$text = '<p>' . __( 'When you register, we store the details you enter in the registration form, your membership history and your payments. You can download your data or ask us to delete your account from your account page.', 'memzu-membership' ) . '</p>'
			. '<p>' . __( 'Payments are processed by the payment provider you choose at checkout (for example PayPal). We send it the plan, the amount and an invoice number; card details never touch our site.', 'memzu-membership' ) . '</p>';
		/**
		 * Suggested privacy policy text; add-ons describe the services they use.
		 *
		 * @param string $text HTML.
		 */
		$text = (string) apply_filters( 'memzu_privacy_policy_text', $text );
		wp_add_privacy_policy_content( 'Memzu', wp_kses_post( wpautop( $text, false ) ) );
	}
}
