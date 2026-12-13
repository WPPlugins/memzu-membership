<?php
/**
 * Transactional emails with editable templates.
 *
 * @package Memzu
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Emails.
 */
class Memzu_Emails {

	/**
	 * Hooks.
	 */
	public static function init() {
		add_filter( 'wp_mail_from_name', array( __CLASS__, 'from_name' ), 20 );
		add_filter( 'wp_mail_from', array( __CLASS__, 'from_email' ), 20 );
	}

	/**
	 * Whether we are currently sending a Memzu email.
	 *
	 * @var bool
	 */
	private static $sending = false;

	/**
	 * Sender name for our emails.
	 *
	 * @param string $name Name.
	 * @return string
	 */
	public static function from_name( $name ) {
		$custom = memzu_get( 'emails.from_name' );
		return self::$sending && $custom ? $custom : $name;
	}

	/**
	 * Sender address for our emails.
	 *
	 * @param string $email Email.
	 * @return string
	 */
	public static function from_email( $email ) {
		$custom = memzu_get( 'emails.from_email' );
		return self::$sending && is_email( $custom ) ? $custom : $email;
	}

	/**
	 * Every email the plugin sends, with default subject and body.
	 *
	 * @return array
	 */
	public static function catalog() {
		$catalog = array(
			'welcome'              => array(
				'group'   => 'account',
				'to'      => 'member',
				'label'   => __( 'Welcome', 'memzu-membership' ),
				'desc'    => __( 'Sent after a new account is ready to use.', 'memzu-membership' ),
				'subject' => __( 'Welcome to {site_name}, {first_name}!', 'memzu-membership' ),
				'body'    => __( "Hi {first_name},\n\nYour account at {site_name} is ready. You can log in any time with your username <strong>{username}</strong>.\n\n{button:Go to my account|{account_url}}\n\nSee you inside!", 'memzu-membership' ),
			),
			'verify_email'         => array(
				'group'   => 'account',
				'to'      => 'member',
				'label'   => __( 'Email verification', 'memzu-membership' ),
				'desc'    => __( 'Asks the new member to confirm their email address.', 'memzu-membership' ),
				'subject' => __( 'Confirm your email for {site_name}', 'memzu-membership' ),
				'body'    => __( "Hi {first_name},\n\nPlease confirm that {user_email} is your email address. The link works for 48 hours.\n\n{button:Confirm my email|{verify_url}}\n\nIf you did not create this account, you can ignore this email.", 'memzu-membership' ),
			),
			'email_change'         => array(
				'group'   => 'account',
				'to'      => 'member',
				'label'   => __( 'New email address', 'memzu-membership' ),
				'desc'    => __( 'Sent to the new address when a member changes their email. The address changes only after they confirm.', 'memzu-membership' ),
				'subject' => __( 'Confirm your new email for {site_name}', 'memzu-membership' ),
				'body'    => __( "Hi {first_name},\n\nYou asked to use this address for your {site_name} account. The link works for 24 hours.\n\n{button:Confirm my new email|{confirm_url}}\n\nIf you did not ask for this, ignore this email and nothing will change.", 'memzu-membership' ),
			),
			'pending_approval'     => array(
				'group'   => 'account',
				'to'      => 'member',
				'label'   => __( 'Awaiting approval', 'memzu-membership' ),
				'desc'    => __( 'Tells the member their account is waiting for review.', 'memzu-membership' ),
				'subject' => __( 'Your {site_name} account is under review', 'memzu-membership' ),
				'body'    => __( "Hi {first_name},\n\nThanks for signing up. Our team reviews every new account and we will email you as soon as yours is approved.", 'memzu-membership' ),
			),
			'account_approved'     => array(
				'group'   => 'account',
				'to'      => 'member',
				'label'   => __( 'Account approved', 'memzu-membership' ),
				'desc'    => __( 'Sent when an admin approves an account.', 'memzu-membership' ),
				'subject' => __( 'You are in! Your {site_name} account is approved', 'memzu-membership' ),
				'body'    => __( "Hi {first_name},\n\nGood news: your account has been approved.\n\n{button:Log in now|{login_url}}", 'memzu-membership' ),
			),
			'account_rejected'     => array(
				'group'   => 'account',
				'to'      => 'member',
				'label'   => __( 'Account rejected', 'memzu-membership' ),
				'desc'    => __( 'Sent when an admin rejects an account.', 'memzu-membership' ),
				'subject' => __( 'About your {site_name} account', 'memzu-membership' ),
				'body'    => __( "Hi {first_name},\n\nUnfortunately we could not approve your account at this time. Reply to this email if you think this was a mistake.", 'memzu-membership' ),
			),
			'password_reset'       => array(
				'group'   => 'account',
				'to'      => 'member',
				'label'   => __( 'Password reset', 'memzu-membership' ),
				'desc'    => __( 'Contains the link to choose a new password.', 'memzu-membership' ),
				'subject' => __( 'Reset your {site_name} password', 'memzu-membership' ),
				'body'    => __( "Hi {first_name},\n\nSomeone asked to reset the password for {username}. If that was you, choose a new password here:\n\n{button:Choose a new password|{reset_url}}\n\nIf it was not you, just ignore this email and nothing will change.", 'memzu-membership' ),
			),
			'admin_new_user'       => array(
				'group'   => 'admin',
				'to'      => 'admin',
				'label'   => __( 'New member (admin)', 'memzu-membership' ),
				'desc'    => __( 'Tells the site admin about a new registration.', 'memzu-membership' ),
				'subject' => __( '[{site_name}] New member: {display_name}', 'memzu-membership' ),
				'body'    => __( "A new member just joined.\n\nName: {display_name}\nEmail: {user_email}\nStatus: {status}\n\n{button:Open in Memzu|{admin_member_url}}", 'memzu-membership' ),
			),
			'admin_new_payment'    => array(
				'group'   => 'admin',
				'to'      => 'admin',
				'label'   => __( 'New payment (admin)', 'memzu-membership' ),
				'desc'    => __( 'Tells the site admin about a completed payment.', 'memzu-membership' ),
				'subject' => __( '[{site_name}] Payment received: {amount}', 'memzu-membership' ),
				'body'    => __( "{display_name} paid {amount} for {plan_name} via {gateway}.\n\nInvoice: {invoice_number}", 'memzu-membership' ),
			),
			'payment_receipt'      => array(
				'group'   => 'billing',
				'to'      => 'member',
				'label'   => __( 'Payment receipt', 'memzu-membership' ),
				'desc'    => __( 'Confirms a successful payment.', 'memzu-membership' ),
				'subject' => __( 'Receipt {invoice_number} from {site_name}', 'memzu-membership' ),
				'body'    => __( "Hi {first_name},\n\nThanks for your payment of <strong>{amount}</strong> for {plan_name}.\n\nInvoice: {invoice_number}\nDate: {date}\n\n{button:View invoice|{invoice_url}}", 'memzu-membership' ),
			),
			'membership_activated' => array(
				'group'   => 'membership',
				'to'      => 'member',
				'label'   => __( 'Membership activated', 'memzu-membership' ),
				'desc'    => __( 'Sent when a membership becomes active.', 'memzu-membership' ),
				'subject' => __( 'Your {plan_name} membership is active', 'memzu-membership' ),
				'body'    => __( "Hi {first_name},\n\nYour <strong>{plan_name}</strong> membership is now active. {expiry_sentence}\n\n{button:Explore your membership|{account_url}}", 'memzu-membership' ),
			),
			'membership_expiring'  => array(
				'group'   => 'membership',
				'to'      => 'member',
				'label'   => __( 'Membership expiring soon', 'memzu-membership' ),
				'desc'    => __( 'Reminder sent before a membership ends.', 'memzu-membership' ),
				'subject' => __( 'Your {plan_name} membership ends on {expires_at}', 'memzu-membership' ),
				'body'    => __( "Hi {first_name},\n\nA quick reminder that your {plan_name} membership ends on <strong>{expires_at}</strong>. Renew now to keep your access.\n\n{button:Renew membership|{renew_url}}", 'memzu-membership' ),
			),
			'membership_expired'   => array(
				'group'   => 'membership',
				'to'      => 'member',
				'label'   => __( 'Membership expired', 'memzu-membership' ),
				'desc'    => __( 'Sent when a membership has ended.', 'memzu-membership' ),
				'subject' => __( 'Your {plan_name} membership has ended', 'memzu-membership' ),
				'body'    => __( "Hi {first_name},\n\nYour {plan_name} membership has ended. We would love to have you back.\n\n{button:Renew membership|{renew_url}}", 'memzu-membership' ),
			),
			'membership_cancelled' => array(
				'group'   => 'membership',
				'to'      => 'member',
				'label'   => __( 'Membership cancelled', 'memzu-membership' ),
				'desc'    => __( 'Confirms a cancellation.', 'memzu-membership' ),
				'subject' => __( 'Your {plan_name} membership was cancelled', 'memzu-membership' ),
				'body'    => __( "Hi {first_name},\n\nYour {plan_name} membership has been cancelled. {expiry_sentence}", 'memzu-membership' ),
			),
		);

		/**
		 * Every email the plugin can send; add-ons add their own.
		 *
		 * @param array $catalog Catalog.
		 */
		return (array) apply_filters( 'memzu_email_catalog', $catalog );
	}

	/**
	 * Variables available to every template.
	 *
	 * @return array name => description
	 */
	public static function variables() {
		$vars = array(
			'site_name'       => __( 'Site title', 'memzu-membership' ),
			'site_url'        => __( 'Site address', 'memzu-membership' ),
			'first_name'      => __( 'Member first name', 'memzu-membership' ),
			'last_name'       => __( 'Member last name', 'memzu-membership' ),
			'display_name'    => __( 'Member display name', 'memzu-membership' ),
			'username'        => __( 'Username', 'memzu-membership' ),
			'user_email'      => __( 'Member email', 'memzu-membership' ),
			'login_url'       => __( 'Login page', 'memzu-membership' ),
			'account_url'     => __( 'Account page', 'memzu-membership' ),
			'verify_url'      => __( 'Email confirmation link', 'memzu-membership' ),
			'confirm_url'     => __( 'New email confirmation link', 'memzu-membership' ),
			'reset_url'       => __( 'Password reset link', 'memzu-membership' ),
			'plan_name'       => __( 'Plan name', 'memzu-membership' ),
			'amount'          => __( 'Payment amount', 'memzu-membership' ),
			'invoice_number'  => __( 'Invoice number', 'memzu-membership' ),
			'invoice_url'     => __( 'Invoice link', 'memzu-membership' ),
			'expires_at'      => __( 'Membership end date', 'memzu-membership' ),
			'renew_url'       => __( 'Renewal link', 'memzu-membership' ),
			'date'            => __( 'Today', 'memzu-membership' ),
			'button:Text|URL' => __( 'A brand-colored button', 'memzu-membership' ),
		);

		/**
		 * Variables listed in the email editor.
		 *
		 * @param array $vars name => description.
		 */
		return (array) apply_filters( 'memzu_email_variables', $vars );
	}

	/**
	 * Resolved template (saved override or default).
	 *
	 * @param string $key Template key.
	 * @return array|null
	 */
	public static function template( $key ) {
		$catalog = self::catalog();
		if ( ! isset( $catalog[ $key ] ) ) {
			return null;
		}
		$tpl   = $catalog[ $key ];
		$saved = memzu_get( 'emails.templates.' . $key );

		$tpl['enabled'] = true;
		if ( is_array( $saved ) ) {
			$tpl['enabled'] = ! empty( $saved['enabled'] ) || ! empty( $tpl['required'] );
			if ( ! empty( $saved['subject'] ) ) {
				$tpl['subject'] = $saved['subject'];
			}
			if ( ! empty( $saved['body'] ) && ( empty( $tpl['required'] ) || false !== strpos( $saved['body'], '{code}' ) ) ) {
				$tpl['body'] = $saved['body'];
			}
		}
		return $tpl;
	}

	/**
	 * Sends a template email.
	 *
	 * @param string $key     Template key.
	 * @param int    $user_id Member (0 for admin-only).
	 * @param array  $vars    Extra variables.
	 * @param string $to      Override recipient.
	 * @return bool
	 */
	public static function send( $key, $user_id, $vars = array(), $to = '' ) {
		$tpl = self::template( $key );
		if ( ! $tpl || ! $tpl['enabled'] ) {
			return false;
		}

		$vars = array_merge( self::user_vars( $user_id ), $vars );

		if ( ! $to ) {
			$to = 'admin' === $tpl['to'] ? self::admin_email() : ( isset( $vars['user_email'] ) ? $vars['user_email'] : '' );
		}
		if ( ! is_email( $to ) ) {
			return false;
		}

		$subject = wp_strip_all_tags( self::replace( $tpl['subject'], $vars, false ) );
		$html    = self::wrap( self::replace( $tpl['body'], $vars, true ), $subject );

		self::$sending = true;
		$sent          = wp_mail( $to, $subject, $html, array( 'Content-Type: text/html; charset=UTF-8' ) );
		self::$sending = false;

		return (bool) $sent;
	}

	/**
	 * Builds the HTML preview of a template (admin).
	 *
	 * @param string $subject Subject.
	 * @param string $body    Body.
	 * @return string
	 */
	public static function preview( $subject, $body ) {
		$user = wp_get_current_user();
		$vars = array_merge(
			self::user_vars( $user->ID ),
			array(
				'plan_name'         => 'Pro',
				'amount'            => memzu_price( 12 ),
				'invoice_number'    => memzu_get( 'payments.invoice_prefix', 'MZ-' ) . '0042',
				'invoice_url'       => home_url( '/' ),
				'expires_at'        => wp_date( get_option( 'date_format' ), time() + 30 * DAY_IN_SECONDS ),
				'expiry_sentence'   => __( 'It renews automatically every month.', 'memzu-membership' ),
				'verify_url'        => home_url( '/' ),
				'reset_url'         => home_url( '/' ),
				'renew_url'         => home_url( '/' ),
				'status'            => __( 'Approved', 'memzu-membership' ),
				'gateway'           => 'PayPal',
			)
		);
		/**
		 * Sample values for the email preview.
		 *
		 * @param array $vars Values.
		 */
		$vars = (array) apply_filters( 'memzu_email_sample_vars', $vars );
		$subject = self::replace( $subject, $vars, false );
		return self::wrap( self::replace( $body, $vars, true ), wp_strip_all_tags( $subject ) );
	}

	/**
	 * Admin notification address.
	 *
	 * @return string
	 */
	public static function admin_email() {
		$custom = memzu_get( 'registration.admin_email' );
		return is_email( $custom ) ? $custom : get_option( 'admin_email' );
	}

	/**
	 * Variables for a user.
	 *
	 * @param int $user_id User.
	 * @return array
	 */
	public static function user_vars( $user_id ) {
		$vars = array(
			'site_name'   => wp_specialchars_decode( get_bloginfo( 'name' ), ENT_QUOTES ),
			'site_url'    => home_url( '/' ),
			'login_url'   => memzu_page_url( 'login' ),
			'account_url' => memzu_page_url( 'account' ),
			'renew_url'   => memzu_page_url( 'plans' ),
			'date'        => wp_date( get_option( 'date_format' ) ),
		);
		$user = $user_id ? get_userdata( $user_id ) : null;
		if ( $user ) {
			$first = $user->first_name ? $user->first_name : $user->display_name;
			$vars  = array_merge(
				$vars,
				array(
					'first_name'       => $first,
					'last_name'        => $user->last_name,
					'display_name'     => $user->display_name,
					'username'         => $user->user_login,
					'user_email'       => $user->user_email,
					'status'           => Memzu_Users::status_label( Memzu_Users::status( $user->ID ) ),
					'admin_member_url' => admin_url( 'admin.php?page=memzu#/members/' . $user->ID ),
				)
			);
		}
		return $vars;
	}

	/**
	 * Replaces {variables} and {button:Text|URL}.
	 *
	 * @param string $text Text.
	 * @param array  $vars Variables.
	 * @param bool   $html Whether the output is HTML.
	 * @return string
	 */
	public static function replace( $text, $vars, $html ) {
		/**
		 * Variables that hold ready-made HTML (inserted as they are, after formatting).
		 *
		 * @param string[] $keys Keys.
		 */
		$html_vars = (array) apply_filters( 'memzu_email_html_vars', array() );
		foreach ( $vars as $key => $value ) {
			if ( in_array( $key, $html_vars, true ) ) {
				continue;
			}
			$text = str_replace( '{' . $key . '}', $html ? esc_html( (string) $value ) : (string) $value, $text );
		}

		if ( ! $html ) {
			return $text;
		}

		$text  = wpautop( $text );
		foreach ( $html_vars as $key ) {
			$text = str_replace( '{' . $key . '}', isset( $vars[ $key ] ) ? wp_kses_post( $vars[ $key ] ) : '', $text );
		}
		$brand = sanitize_hex_color( memzu_get( 'general.brand_color', '#4f46e5' ) );
		$brand = $brand ? $brand : '#4f46e5';

		return preg_replace_callback(
			'/\{button:([^|}]+)\|([^}]+)\}/',
			static function ( $m ) use ( $brand ) {
				return '<a href="' . esc_url( html_entity_decode( $m[2] ) ) . '" style="display:inline-block;background:' . esc_attr( $brand ) . ';color:#ffffff;text-decoration:none;font-weight:600;padding:12px 22px;border-radius:10px;">' . esc_html( $m[1] ) . '</a>';
			},
			$text
		);
	}

	/**
	 * Wraps content in the email layout.
	 *
	 * @param string $content HTML content (already escaped).
	 * @param string $title   Title.
	 * @return string
	 */
	public static function wrap( $content, $title ) {
		$brand  = sanitize_hex_color( memzu_get( 'general.brand_color', '#4f46e5' ) );
		$brand  = $brand ? $brand : '#4f46e5';
		$logo   = memzu_get( 'emails.logo' );
		$footer = memzu_get( 'emails.footer' );
		$site   = get_bloginfo( 'name' );

		$head = $logo
			? '<img src="' . esc_url( $logo ) . '" alt="' . esc_attr( $site ) . '" style="max-height:40px;max-width:180px;">'
			: '<span style="font-size:18px;font-weight:700;color:#0f172a;">' . esc_html( $site ) . '</span>';

		return '<!doctype html><html><head><meta charset="utf-8"><meta name="viewport" content="width=device-width"><title>' . esc_html( $title ) . '</title></head>'
			. '<body style="margin:0;padding:0;background:#f4f5f8;font-family:-apple-system,BlinkMacSystemFont,Segoe UI,Roboto,Helvetica,Arial,sans-serif;color:#334155;">'
			. '<table role="presentation" width="100%" cellspacing="0" cellpadding="0" style="background:#f4f5f8;padding:32px 12px;"><tr><td align="center">'
			. '<table role="presentation" width="100%" cellspacing="0" cellpadding="0" style="max-width:560px;">'
			. '<tr><td style="padding:0 4px 18px;">' . $head . '</td></tr>'
			. '<tr><td style="background:#ffffff;border-radius:16px;border:1px solid #e7e9f0;overflow:hidden;">'
			. '<div style="height:4px;background:' . esc_attr( $brand ) . ';"></div>'
			. '<div style="padding:32px 32px 28px;font-size:15px;line-height:1.65;">' . $content . '</div>'
			. '</td></tr>'
			. '<tr><td style="padding:18px 4px;font-size:12px;color:#94a3b8;line-height:1.6;">' . ( $footer ? wp_kses_post( $footer ) : esc_html( $site ) . ' · ' . esc_html( home_url( '/' ) ) ) . '</td></tr>'
			. '</table></td></tr></table></body></html>';
	}
}
