<?php
/**
 * Small helpers shared by every module.
 *
 * @package Memzu
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Whether the current user may manage Memzu.
 *
 * @return bool
 */
function memzu_can_manage() {
	return current_user_can( MEMZU_CAP ) || current_user_can( 'manage_options' );
}

/**
 * Reads a setting by dotted path, e.g. memzu_get( 'login.max_attempts' ).
 *
 * @param string $path     Dotted path.
 * @param mixed  $fallback Value when missing.
 * @return mixed
 */
function memzu_get( $path, $fallback = null ) {
	$node = Memzu_Settings::all();
	foreach ( explode( '.', $path ) as $key ) {
		if ( ! is_array( $node ) || ! array_key_exists( $key, $node ) ) {
			return $fallback;
		}
		$node = $node[ $key ];
	}
	return $node;
}

/**
 * Database table name.
 *
 * @param string $name Short name (plans, memberships, payments, activity).
 * @return string
 */
function memzu_table( $name ) {
	global $wpdb;
	return $wpdb->prefix . 'memzu_' . $name;
}

/**
 * Current time in MySQL format (UTC).
 *
 * @return string
 */
function memzu_now() {
	return gmdate( 'Y-m-d H:i:s' );
}

/**
 * URL of one of the plugin pages (login, register, account, members, plans, checkout, profile).
 *
 * @param string $key  Page key.
 * @param array  $args Query args.
 * @return string
 */
function memzu_page_url( $key, $args = array() ) {
	$id  = absint( memzu_get( 'general.pages.' . $key, 0 ) );
	$url = $id ? get_permalink( $id ) : '';

	if ( ! $url ) {
		$fallback = array(
			'login'    => wp_login_url(),
			'register' => wp_registration_url(),
			'account'  => admin_url( 'profile.php' ),
		);
		$url      = isset( $fallback[ $key ] ) ? $fallback[ $key ] : home_url( '/' );
	}

	return $args ? add_query_arg( $args, $url ) : $url;
}

/**
 * Formats an amount in the store currency.
 *
 * @param float  $amount   Amount.
 * @param string $currency Currency code.
 * @return string
 */
function memzu_price( $amount, $currency = '' ) {
	$currency = $currency ? $currency : memzu_get( 'payments.currency', 'USD' );
	$symbols  = memzu_currencies();
	$symbol   = isset( $symbols[ $currency ] ) ? $symbols[ $currency ]['symbol'] : $currency . ' ';
	$decimals = in_array( $currency, array( 'JPY', 'KRW', 'VND' ), true ) ? 0 : 2;
	$number   = number_format_i18n( (float) $amount, $decimals );

	return 'after' === memzu_get( 'payments.currency_position', 'before' ) ? $number . $symbol : $symbol . $number;
}

/**
 * Supported currencies.
 *
 * @return array
 */
function memzu_currencies() {
	return array(
		'USD' => array( 'name' => 'US Dollar', 'symbol' => '$' ),
		'EUR' => array( 'name' => 'Euro', 'symbol' => '€' ),
		'GBP' => array( 'name' => 'British Pound', 'symbol' => '£' ),
		'BDT' => array( 'name' => 'Bangladeshi Taka', 'symbol' => '৳' ),
		'INR' => array( 'name' => 'Indian Rupee', 'symbol' => '₹' ),
		'CAD' => array( 'name' => 'Canadian Dollar', 'symbol' => 'CA$' ),
		'AUD' => array( 'name' => 'Australian Dollar', 'symbol' => 'A$' ),
		'JPY' => array( 'name' => 'Japanese Yen', 'symbol' => '¥' ),
		'CHF' => array( 'name' => 'Swiss Franc', 'symbol' => 'CHF ' ),
		'SEK' => array( 'name' => 'Swedish Krona', 'symbol' => 'kr ' ),
		'NZD' => array( 'name' => 'New Zealand Dollar', 'symbol' => 'NZ$' ),
		'SGD' => array( 'name' => 'Singapore Dollar', 'symbol' => 'S$' ),
		'BRL' => array( 'name' => 'Brazilian Real', 'symbol' => 'R$' ),
		'MXN' => array( 'name' => 'Mexican Peso', 'symbol' => 'MX$' ),
		'ZAR' => array( 'name' => 'South African Rand', 'symbol' => 'R ' ),
		'PKR' => array( 'name' => 'Pakistani Rupee', 'symbol' => 'Rs ' ),
		'AED' => array( 'name' => 'UAE Dirham', 'symbol' => 'AED ' ),
		'MYR' => array( 'name' => 'Malaysian Ringgit', 'symbol' => 'RM ' ),
		'PHP' => array( 'name' => 'Philippine Peso', 'symbol' => '₱' ),
		'NGN' => array( 'name' => 'Nigerian Naira', 'symbol' => '₦' ),
	);
}

/**
 * Formats a UTC MySQL date in the site's timezone.
 *
 * @param string $mysql  Date (UTC).
 * @param string $format Optional format.
 * @return string
 */
function memzu_date( $mysql, $format = '' ) {
	if ( ! $mysql || '0000-00-00 00:00:00' === $mysql ) {
		return '';
	}
	$format = $format ? $format : get_option( 'date_format' );
	return wp_date( $format, strtotime( $mysql . ' UTC' ) );
}

/**
 * Anonymized, salted fingerprint of the visitor's IP (never stores the raw IP).
 *
 * @return string
 */
function memzu_ip_hash() {
	$ip = isset( $_SERVER['REMOTE_ADDR'] ) ? sanitize_text_field( wp_unslash( $_SERVER['REMOTE_ADDR'] ) ) : '';
	return md5( wp_privacy_anonymize_ip( $ip ) . wp_salt( 'nonce' ) );
}

/**
 * Simple per-visitor rate limit.
 *
 * @param string $bucket Bucket name.
 * @param int    $max    Allowed hits.
 * @param int    $window Window in seconds.
 * @return bool True when the limit is reached.
 */
function memzu_rate_limited( $bucket, $max, $window ) {
	$key   = 'memzu_rl_' . md5( $bucket . memzu_ip_hash() );
	$count = (int) get_transient( $key );
	if ( $count >= $max ) {
		return true;
	}
	set_transient( $key, $count + 1, $window );
	return false;
}

/**
 * Renders a template. Themes may override it in /memzu/{name}.php.
 *
 * @param string $name Template name without extension.
 * @param array  $args Variables.
 * @return string
 */
function memzu_template( $name, $args = array() ) {
	$name     = sanitize_file_name( $name );
	$override = locate_template( 'memzu/' . $name . '.php' );
	/**
	 * Folder that holds a template file (add-ons ship their own templates).
	 *
	 * @param string $dir  Folder with a trailing slash.
	 * @param string $name Template name.
	 */
	$dir      = (string) apply_filters( 'memzu_template_dir', MEMZU_PATH . 'templates/', $name );
	$file     = $override ? $override : $dir . $name . '.php';

	if ( ! file_exists( $file ) ) {
		return '';
	}

	ob_start();
	include $file;
	return (string) ob_get_clean();
}

/**
 * Inline SVG icon used in front-end templates.
 *
 * @param string $name Icon name.
 * @return string Safe SVG markup.
 */
function memzu_icon( $name ) {
	$icons = array(
		'user'     => '<circle cx="12" cy="8" r="4"/><path d="M4 21a8 8 0 0 1 16 0"/>',
		'mail'     => '<rect x="3" y="5" width="18" height="14" rx="2"/><path d="m3 7 9 6 9-6"/>',
		'lock'     => '<rect x="4" y="11" width="16" height="10" rx="2"/><path d="M8 11V7a4 4 0 0 1 8 0v4"/>',
		'eye'      => '<path d="M2 12s3.5-7 10-7 10 7 10 7-3.5 7-10 7S2 12 2 12z"/><circle cx="12" cy="12" r="3"/>',
		'eyeoff'   => '<path d="M3 3l18 18M10.6 5.1A10 10 0 0 1 12 5c6.5 0 10 7 10 7a17 17 0 0 1-3.2 4.2M6.6 6.6A17 17 0 0 0 2 12s3.5 7 10 7a9.7 9.7 0 0 0 5.4-1.6"/><path d="M9.9 9.9a3 3 0 0 0 4.2 4.2"/>',
		'check'    => '<path d="M20 6 9 17l-5-5"/>',
		'x'        => '<path d="M18 6 6 18M6 6l12 12"/>',
		'arrow'    => '<path d="M5 12h14M13 6l6 6-6 6"/>',
		'back'     => '<path d="M19 12H5M11 18l-6-6 6-6"/>',
		'home'     => '<path d="m3 11 9-7 9 7"/><path d="M5 10v10h14V10"/>',
		'card'     => '<rect x="2" y="5" width="20" height="14" rx="2"/><path d="M2 10h20"/>',
		'receipt'  => '<path d="M5 3h14v18l-3-2-2 2-2-2-2 2-2-2-3 2z"/><path d="M9 8h6M9 12h6"/>',
		'shield'   => '<path d="M12 22s8-4 8-10V5l-8-3-8 3v7c0 6 8 10 8 10z"/>',
		'logout'   => '<path d="M9 21H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h4M16 17l5-5-5-5M21 12H9"/>',
		'crown'    => '<path d="m3 8 4 4 5-7 5 7 4-4-2 11H5z"/>',
		'search'   => '<circle cx="11" cy="11" r="7"/><path d="m20 20-4-4"/>',
		'sparkle'  => '<path d="M12 3l1.9 5.1L19 10l-5.1 1.9L12 17l-1.9-5.1L5 10l5.1-1.9z"/>',
		'calendar' => '<rect x="3" y="5" width="18" height="16" rx="2"/><path d="M3 10h18M8 3v4M16 3v4"/>',
		'globe'    => '<circle cx="12" cy="12" r="9"/><path d="M3 12h18M12 3a14 14 0 0 1 0 18M12 3a14 14 0 0 0 0 18"/>',
		'download' => '<path d="M21 15v4a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2v-4M7 10l5 5 5-5M12 15V3"/>',
		'trash'    => '<path d="M3 6h18M8 6V4h8v2M19 6l-1 14H6L5 6"/>',
		'upload'   => '<path d="M21 15v4a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2v-4M17 8l-5-5-5 5M12 3v12"/>',
		'tag'      => '<path d="M20.6 13.4 13.4 20.6a2 2 0 0 1-2.8 0L3 13V3h10l7.6 7.6a2 2 0 0 1 0 2.8z"/><circle cx="7.5" cy="7.5" r="1.5"/>',
		'bank'     => '<path d="M3 10h18L12 4zM5 10v8M9 10v8M15 10v8M19 10v8M3 21h18"/>',
		'paypal'   => '<path d="M7 21 9 7h6a4 4 0 0 1 0 8h-4l-1 6z"/><path d="M5 17 7 3h7a4 4 0 0 1 3.8 2.8"/>',
		'filter'   => '<path d="M3 5h18l-7 8v6l-4 2v-8z"/>',
		// Industry marks for brand panels.
		'rocket'  => '<path d="M4.5 16.5c-1.5 1.3-2 5-2 5s3.7-.5 5-2c.7-.8.7-2.1-.1-2.9a2.1 2.1 0 0 0-2.9-.1z"/><path d="M12 15l-3-3a22 22 0 0 1 2-3.9A12.9 12.9 0 0 1 22 2c0 2.7-.8 7.5-6 11a22.4 22.4 0 0 1-4 2z"/><path d="M9 12H4s.6-3 2-4c1.6-1.1 5 0 5 0M12 15v5s3-.6 4-2c1.1-1.6 0-5 0-5"/>',
		'graduation' => '<path d="M22 10 12 5 2 10l10 5 10-5z"/><path d="M6 12v5c3 2 9 2 12 0v-5M22 10v6"/>',
		'dumbbell' => '<path d="M6.5 6.5v11M17.5 6.5v11M3.5 9v6M20.5 9v6M6.5 12h11"/>',
		'pulse'   => '<path d="M19 14c1.5-1.5 3-3.2 3-5.5A5.5 5.5 0 0 0 16.5 3c-1.8 0-3 .5-4.5 2-1.5-1.5-2.7-2-4.5-2A5.5 5.5 0 0 0 2 8.5c0 2.3 1.5 4 3 5.5l7 7z"/><path d="M3.5 12h4l1.5-3 3 6 1.5-3h7"/>',
		'building' => '<path d="m3 11 9-7 9 7"/><path d="M5 10v10h14V10M10 20v-6h4v6"/>',
		'bag'     => '<path d="M5 8h14l-1 13H6z"/><path d="M9 8V6a3 3 0 0 1 6 0v2"/>',
		'heart'   => '<path d="M19 14c1.5-1.5 3-3.2 3-5.5A5.5 5.5 0 0 0 16.5 3c-1.8 0-3 .5-4.5 2-1.5-1.5-2.7-2-4.5-2A5.5 5.5 0 0 0 2 8.5c0 2.3 1.5 4 3 5.5l7 7z"/>',
		'newspaper' => '<path d="M4 5h13v14a2 2 0 0 0 2 2H6a2 2 0 0 1-2-2z"/><path d="M17 9h3v10a2 2 0 0 1-2 2M8 9h5M8 13h5M8 17h3"/>',
		'mic'     => '<rect x="9" y="3" width="6" height="11" rx="3"/><path d="M5 11a7 7 0 0 0 14 0M12 18v3"/>',
		'ticket'  => '<path d="M3 9a3 3 0 0 0 0 6v3a1 1 0 0 0 1 1h16a1 1 0 0 0 1-1v-3a3 3 0 0 1 0-6V6a1 1 0 0 0-1-1H4a1 1 0 0 0-1 1z"/><path d="M14 5v14"/>',
		'chart'   => '<path d="M3 3v18h18"/><path d="m7 15 4-4 3 3 6-6"/>',
		'briefcase' => '<rect x="3" y="7" width="18" height="13" rx="2"/><path d="M8 7V5a2 2 0 0 1 2-2h4a2 2 0 0 1 2 2v2M3 13h18"/>',
		'users'   => '<circle cx="9" cy="8" r="3.5"/><path d="M2.5 20a6.5 6.5 0 0 1 13 0M16 4.5a3.5 3.5 0 0 1 0 7M18 14a6.5 6.5 0 0 1 3.5 6"/>',
		'star'    => '<path d="m12 3 2.8 5.7 6.2.9-4.5 4.4 1 6.2L12 17.3 6.5 20.2l1-6.2L3 9.6l6.2-.9z"/>',
	);
	if ( ! isset( $icons[ $name ] ) ) {
		return '';
	}
	return '<svg class="mz-ico" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">' . $icons[ $name ] . '</svg>';
}

/**
 * Allowed tags for memzu_icon() output.
 *
 * @return array
 */
function memzu_svg_kses() {
	$common = array(
		'fill'            => true,
		'stroke'          => true,
		'stroke-width'    => true,
		'stroke-linecap'  => true,
		'stroke-linejoin' => true,
		'd'               => true,
		'cx'              => true,
		'cy'              => true,
		'r'               => true,
		'x'               => true,
		'y'               => true,
		'width'           => true,
		'height'          => true,
		'rx'              => true,
		'class'           => true,
	);
	return array(
		'svg'    => array_merge(
			$common,
			array(
				'viewbox'     => true,
				'aria-hidden' => true,
				'xmlns'       => true,
			)
		),
		'path'   => $common,
		'circle' => $common,
		'rect'   => $common,
	);
}

/**
 * Echoes an icon safely.
 *
 * @param string $name Icon name.
 */
function memzu_the_icon( $name ) {
	echo wp_kses( memzu_icon( $name ), memzu_svg_kses() );
}

/**
 * Brand color CSS variables for front-end output.
 *
 * @return string
 */
function memzu_brand_css() {
	$color = sanitize_hex_color( memzu_get( 'general.brand_color', '#4f46e5' ) );
	$color = $color ? $color : '#4f46e5';
	return ':root{--mz-brand:' . $color . ';}';
}

/**
 * Generates a random URL-safe token.
 *
 * @param int $length Length.
 * @return string
 */
function memzu_token( $length = 32 ) {
	return wp_generate_password( $length, false, false );
}

/**
 * Ensures a value is a list of positive integers.
 *
 * @param mixed $value Value.
 * @return int[]
 */
function memzu_int_list( $value ) {
	if ( is_string( $value ) ) {
		$value = explode( ',', $value );
	}
	if ( ! is_array( $value ) ) {
		return array();
	}
	return array_values( array_filter( array_map( 'absint', $value ) ) );
}

/**
 * Recursively sanitizes decoded JSON-like data coming from the admin app.
 * Strings become plain text; keys become slugs.
 *
 * @param mixed $data Data.
 * @return mixed
 */
function memzu_clean_deep( $data ) {
	if ( is_array( $data ) ) {
		$out = array();
		foreach ( $data as $key => $value ) {
			$key         = is_int( $key ) ? $key : preg_replace( '/[^a-zA-Z0-9_\-]/', '', (string) $key );
			$out[ $key ] = memzu_clean_deep( $value );
		}
		return $out;
	}
	if ( is_bool( $data ) || is_int( $data ) || is_float( $data ) || null === $data ) {
		return $data;
	}
	return sanitize_text_field( (string) $data );
}

/**
 * Cleans submitted data before anything else reads it: every value is sanitized,
 * nested arrays included. Keys in $raw_keys are passwords and stay exactly as typed
 * (WordPress never alters passwords either); keys in $multiline_keys keep their line breaks.
 *
 * @param array    $data           Unslashed data.
 * @param string[] $raw_keys       Password keys.
 * @param string[] $multiline_keys Keys of multi-line text.
 * @return array
 */
function memzu_clean_input( $data, $raw_keys = array(), $multiline_keys = array() ) {
	$out = array();
	foreach ( (array) $data as $key => $value ) {
		$key = is_int( $key ) ? $key : sanitize_text_field( (string) $key );
		if ( is_array( $value ) ) {
			$out[ $key ] = memzu_clean_input( $value );
		} elseif ( in_array( $key, $raw_keys, true ) ) {
			$out[ $key ] = is_scalar( $value ) ? (string) $value : '';
		} elseif ( in_array( $key, $multiline_keys, true ) ) {
			$out[ $key ] = sanitize_textarea_field( (string) $value );
		} else {
			$out[ $key ] = is_scalar( $value ) ? sanitize_text_field( (string) $value ) : '';
		}
	}
	return $out;
}

/**
 * The submitted form data, cleaned with the field types of a form.
 *
 * @param array $schema Form schema (or an empty array).
 * @return array
 */
function memzu_posted( $schema = array() ) {
	$raw   = array( 'password', 'pass1', 'pass2', 'current' );
	$multi = array();
	foreach ( isset( $schema['fields'] ) ? (array) $schema['fields'] : array() as $field ) {
		if ( in_array( $field['type'], array( 'user_pass', 'user_pass_confirm', 'login_password' ), true ) ) {
			$raw[] = 'mz_' . $field['id'];
		} elseif ( in_array( $field['type'], array( 'textarea', 'description' ), true ) ) {
			$multi[] = 'mz_' . $field['id'];
		}
	}
	// phpcs:ignore WordPress.Security.NonceVerification.Missing -- Callers check the nonce first.
	return memzu_clean_input( wp_unslash( $_POST ), $raw, $multi );
}
