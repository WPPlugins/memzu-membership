<?php
/**
 * Settings storage, defaults and sanitization.
 *
 * @package Memzu
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Settings.
 */
class Memzu_Settings {

	/**
	 * Cached merged settings.
	 *
	 * @var array|null
	 */
	private static $cache = null;

	/**
	 * What the settings screen shows instead of a saved secret key. Saving it back keeps the stored key.
	 */
	const MASK = '••••••••••••';

	/**
	 * Keys whose values keep basic HTML.
	 *
	 * @var string[]
	 */
	private static $rich = array( 'instructions', 'message', 'body', 'footer', 'company_details', 'pending_message', 'terms_text' );

	/**
	 * Default settings.
	 *
	 * @return array
	 */
	public static function defaults() {
		$defaults = array(
			'general'      => array(
				'pages'       => array(
					'login'    => 0,
					'register' => 0,
					'account'  => 0,
					'plans'    => 0,
					'checkout' => 0,
				),
				'brand_color' => '#4f46e5',
				'motion'      => true,
				'form_theme'  => 'clean',
			),
			'registration' => array(
				'open'              => true,
				'approval'          => 'auto',
				'default_role'      => 'subscriber',
				'auto_login'        => true,
				'redirect'          => '',
				'min_strength'      => 2,
				'time_trap'         => true,
				'username_from'     => 'email',
				'pending_message'   => '',
				'notify_admin'      => true,
				'admin_email'       => '',
			),
			'login'        => array(
				'login_with'       => 'both',
				'redirect'         => '',
				'logout_redirect'  => '',
				'limit_attempts'   => true,
				'max_attempts'     => 5,
				'lockout_minutes'  => 15,
				'replace_wp_login' => false,
				'hide_admin_bar'   => true,
				'block_admin'      => false,
				'block_admin_roles' => array( 'subscriber' ),
				'remember_default' => true,
			),
			'account'      => array(
				'allow_delete'      => true,
				'delete_mode'       => 'request',
				'show_pass_card'    => true,
				'avatar_upload'     => true,
				'max_avatar_kb'     => 2048,
			),
			'memberships'  => array(
				'allow_multiple'   => false,
				'reminder_days'    => 7,
				'grace_days'       => 0,
				'expired_role'     => '',
			),
			'payments'     => array(
				'currency'          => 'USD',
				'currency_position' => 'before',
				'invoice_prefix'    => 'MZ-',
				'company_name'      => '',
				'company_details'   => '',
				'terms_text'        => '',
				'paypal'            => array(
					'enabled'   => false,
					'mode'      => 'sandbox',
					'client_id' => '',
					'secret'    => '',
				),
			),
			'restrict'     => array(
				'message'        => '',
				'teaser'         => true,
				'teaser_words'   => 55,
				'hide_comments'  => true,
				'hide_in_feeds'  => true,
			),
			'emails'       => array(
				'from_name'  => '',
				'from_email' => '',
				'logo'       => '',
				'footer'     => '',
				'templates'  => array(),
			),
			'advanced'     => array(
				'delete_data' => false,
			),
		);

		/**
		 * Default settings; extensions add their own groups and keys.
		 *
		 * @param array $defaults Defaults.
		 */
		return (array) apply_filters( 'memzu_settings_defaults', $defaults );
	}

	/**
	 * All settings merged over defaults.
	 *
	 * @return array
	 */
	public static function all() {
		if ( null === self::$cache ) {
			$saved       = get_option( 'memzu_settings', array() );
			self::$cache = self::merge( self::defaults(), is_array( $saved ) ? $saved : array() );
		}
		return self::$cache;
	}

	/**
	 * Clears the cache.
	 */
	public static function flush() {
		self::$cache = null;
	}

	/**
	 * Saves sanitized settings.
	 *
	 * @param array $incoming Raw incoming settings.
	 * @return array Saved settings.
	 */
	public static function save( $incoming ) {
		$incoming = is_array( $incoming ) ? $incoming : array();
		// A secret that comes back as the mask (or empty while one is saved) keeps the stored value.
		foreach ( self::secret_paths() as $path ) {
			$sent = self::path_get( $incoming, $path );
			if ( self::MASK === $sent ) {
				$incoming = self::path_set( $incoming, $path, (string) memzu_get( $path, '' ) );
			}
		}
		$clean = self::sanitize( self::defaults(), is_array( $incoming ) ? $incoming : array(), self::all() );
		// Keep saved values this screen does not know about (for example from an add-on that is switched off).
		$saved = get_option( 'memzu_settings', array() );
		$clean = array_replace_recursive( self::unknown( is_array( $saved ) ? $saved : array(), self::defaults() ), $clean );
		update_option( 'memzu_settings', $clean, false );
		self::flush();
		update_option( 'memzu_flush_rewrites', 1, false );
		return self::all();
	}

	/**
	 * Settings that hold secret keys. They never leave the server: the screen gets a mask instead.
	 *
	 * @return string[] Dotted paths.
	 */
	public static function secret_paths() {
		/**
		 * Dotted paths of settings that hold secret keys (API secrets, signing secrets).
		 *
		 * @param string[] $paths Paths.
		 */
		return array_values( (array) apply_filters( 'memzu_secret_settings', array( 'payments.paypal.secret' ) ) );
	}

	/**
	 * All settings for the settings screen, with every saved secret replaced by the mask.
	 *
	 * @return array
	 */
	public static function for_screen() {
		$all = self::all();
		foreach ( self::secret_paths() as $path ) {
			if ( '' !== (string) self::path_get( $all, $path ) ) {
				$all = self::path_set( $all, $path, self::MASK );
			}
		}
		return $all;
	}

	/**
	 * Reads a dotted path from an array.
	 *
	 * @param array  $data Data.
	 * @param string $path Dotted path.
	 * @return mixed|null
	 */
	private static function path_get( $data, $path ) {
		foreach ( explode( '.', $path ) as $key ) {
			if ( ! is_array( $data ) || ! array_key_exists( $key, $data ) ) {
				return null;
			}
			$data = $data[ $key ];
		}
		return $data;
	}

	/**
	 * Writes a dotted path into an array (only where the path already exists).
	 *
	 * @param array  $data  Data.
	 * @param string $path  Dotted path.
	 * @param mixed  $value Value.
	 * @return array
	 */
	private static function path_set( $data, $path, $value ) {
		$keys = explode( '.', $path );
		$key  = array_shift( $keys );
		if ( ! is_array( $data ) || ! array_key_exists( $key, $data ) ) {
			return $data;
		}
		$data[ $key ] = $keys ? self::path_set( $data[ $key ], implode( '.', $keys ), $value ) : $value;
		return $data;
	}

	/**
	 * Saved values whose keys are not in the defaults.
	 *
	 * @param array $saved    Saved settings.
	 * @param array $defaults Defaults.
	 * @return array
	 */
	private static function unknown( $saved, $defaults ) {
		$out = array();
		foreach ( $saved as $key => $value ) {
			if ( ! array_key_exists( $key, $defaults ) ) {
				$out[ $key ] = $value;
			} elseif ( is_array( $value ) && is_array( $defaults[ $key ] ) && $defaults[ $key ] && self::is_assoc( $defaults[ $key ] ) ) {
				$inner = self::unknown( $value, $defaults[ $key ] );
				if ( $inner ) {
					$out[ $key ] = $inner;
				}
			}
		}
		return $out;
	}

	/**
	 * Merges saved values over defaults recursively (associative arrays only).
	 *
	 * @param array $defaults Defaults.
	 * @param array $saved    Saved.
	 * @return array
	 */
	private static function merge( $defaults, $saved ) {
		foreach ( $saved as $key => $value ) {
			if ( isset( $defaults[ $key ] ) && is_array( $defaults[ $key ] ) && is_array( $value ) && self::is_assoc( $defaults[ $key ] ) ) {
				$defaults[ $key ] = self::merge( $defaults[ $key ], $value );
			} else {
				$defaults[ $key ] = $value;
			}
		}
		return $defaults;
	}

	/**
	 * Whether an array is associative.
	 *
	 * @param array $arr Array.
	 * @return bool
	 */
	private static function is_assoc( $arr ) {
		return array() !== $arr && array_keys( $arr ) !== range( 0, count( $arr ) - 1 );
	}

	/**
	 * Sanitizes incoming values against the shape of the defaults.
	 *
	 * @param array $schema   Defaults node.
	 * @param array $incoming Incoming node.
	 * @param array $current  Current node.
	 * @param string $parent  Parent key.
	 * @return array
	 */
	private static function sanitize( $schema, $incoming, $current, $parent = '' ) {
		$out = array();
		foreach ( $schema as $key => $default ) {
			$has   = array_key_exists( $key, $incoming );
			$value = $has ? $incoming[ $key ] : ( isset( $current[ $key ] ) ? $current[ $key ] : $default );

			/**
			 * Cleans a setting an add-on owns (null = use the built-in rules).
			 *
			 * @param mixed  $clean  Clean value or null.
			 * @param string $key    Key.
			 * @param mixed  $value  Submitted value.
			 * @param string $parent Group key.
			 */
			$custom = apply_filters( 'memzu_sanitize_setting', null, $key, $value, $parent );
			if ( null !== $custom ) {
				$out[ $key ] = $custom;
			} elseif ( 'templates' === $key ) {
				$out[ $key ] = self::sanitize_templates( $value );
			} elseif ( 'pages' === $key ) {
				$out[ $key ] = array();
				foreach ( $default as $page => $unused ) {
					$out[ $key ][ $page ] = isset( $value[ $page ] ) ? absint( $value[ $page ] ) : 0;
				}
			} elseif ( is_array( $default ) && self::is_assoc( $default ) ) {
				$out[ $key ] = self::sanitize( $default, is_array( $value ) ? $value : array(), isset( $current[ $key ] ) && is_array( $current[ $key ] ) ? $current[ $key ] : array(), $key );
			} elseif ( is_array( $default ) ) {
				$list        = is_array( $value ) ? $value : array();
				$out[ $key ] = array_values( array_filter( array_map( 'sanitize_text_field', array_map( 'strval', $list ) ) ) );
				if ( in_array( $key, array( 'plans' ), true ) ) {
					$out[ $key ] = memzu_int_list( $out[ $key ] );
				}
				if ( in_array( $key, array( 'block_admin_roles' ), true ) || '_roles' === substr( $key, -6 ) || 'roles' === $key ) {
					$out[ $key ] = array_map( 'sanitize_key', $out[ $key ] );
				}
			} elseif ( is_bool( $default ) ) {
				$out[ $key ] = filter_var( $value, FILTER_VALIDATE_BOOLEAN );
			} elseif ( is_int( $default ) ) {
				$out[ $key ] = max( 0, (int) $value );
			} elseif ( is_float( $default ) ) {
				$out[ $key ] = max( 0, (float) $value );
			} else {
				$out[ $key ] = self::sanitize_string( $key, $value );
			}
		}

		if ( 'payments' === $parent ) {
			$out['currency'] = array_key_exists( $out['currency'], memzu_currencies() ) ? $out['currency'] : 'USD';
		}

		/**
		 * Final checks on one settings group.
		 *
		 * @param array  $out      Clean values.
		 * @param string $parent   Group key.
		 * @param array  $incoming Submitted values.
		 * @param array  $current  Saved values.
		 */
		return (array) apply_filters( 'memzu_settings_sanitize_group', $out, $parent, $incoming, $current );
	}

	/**
	 * Sanitizes one string by key.
	 *
	 * @param string $key   Key.
	 * @param mixed  $value Value.
	 * @return string
	 */
	private static function sanitize_string( $key, $value ) {
		$value = is_scalar( $value ) ? (string) $value : '';

		if ( in_array( $key, self::$rich, true ) ) {
			return wp_kses_post( $value );
		}
		if ( 'redirect' === $key || 'logout_redirect' === $key || 'logo' === $key || '_url' === substr( $key, -4 ) ) {
			return esc_url_raw( $value );
		}
		if ( 'color' === substr( $key, -5 ) ) {
			$color = sanitize_hex_color( $value );
			return $color ? $color : '#4f46e5';
		}
		if ( 'from_email' === $key || 'admin_email' === $key ) {
			return sanitize_email( $value );
		}
		if ( in_array( $key, (array) apply_filters( 'memzu_multiline_setting_keys', array() ), true ) ) {
			return sanitize_textarea_field( $value );
		}
		return sanitize_text_field( $value );
	}

	/**
	 * Sanitizes email template overrides.
	 *
	 * @param mixed $value Templates.
	 * @return array
	 */
	private static function sanitize_templates( $value ) {
		$out = array();
		if ( ! is_array( $value ) ) {
			return $out;
		}
		$known = array_keys( Memzu_Emails::catalog() );
		foreach ( $value as $key => $tpl ) {
			$key = sanitize_key( $key );
			if ( ! in_array( $key, $known, true ) || ! is_array( $tpl ) ) {
				continue;
			}
			$out[ $key ] = array(
				'enabled' => isset( $tpl['enabled'] ) ? filter_var( $tpl['enabled'], FILTER_VALIDATE_BOOLEAN ) : true,
				'subject' => isset( $tpl['subject'] ) ? sanitize_text_field( $tpl['subject'] ) : '',
				'body'    => isset( $tpl['body'] ) ? wp_kses_post( $tpl['body'] ) : '',
			);
		}
		return $out;
	}
}
