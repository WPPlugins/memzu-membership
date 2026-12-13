<?php
/**
 * Form storage (private post type) and form analytics.
 *
 * @package Memzu
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Forms.
 */
class Memzu_Forms {

	const POST_TYPE = 'memzu_form';
	const META      = '_memzu_schema';

	/**
	 * Marks a form that was created but never saved.
	 */
	const FRESH = '_memzu_fresh';

	/**
	 * Registers the private post type that stores forms.
	 */
	public static function register_post_type() {
		if ( post_type_exists( self::POST_TYPE ) ) {
			return;
		}
		register_post_type(
			self::POST_TYPE,
			array(
				'label'           => __( 'Memzu forms', 'memzu-membership' ),
				'public'          => false,
				'show_ui'         => false,
				'show_in_rest'    => false,
				'rewrite'         => false,
				'query_var'       => false,
				'supports'        => array( 'title' ),
				'capability_type' => 'post',
				'capabilities'    => array( 'create_posts' => 'do_not_allow' ),
				'map_meta_cap'    => true,
			)
		);
	}

	/**
	 * Creates a form.
	 *
	 * @param string $title  Title.
	 * @param array  $schema Schema.
	 * @param string $status publish|draft|fresh (fresh = just opened, never saved by anyone).
	 * @return int
	 */
	public static function create( $title, $schema, $status = 'publish' ) {
		$id = wp_insert_post(
			array(
				'post_title'  => sanitize_text_field( $title ),
				'post_type'   => self::POST_TYPE,
				'post_status' => 'publish' === $status ? 'publish' : 'draft',
			)
		);
		if ( ! $id || is_wp_error( $id ) ) {
			return 0;
		}
		update_post_meta( $id, self::META, wp_slash( wp_json_encode( self::sanitize( $schema ) ) ) );
		if ( 'fresh' === $status ) {
			update_post_meta( $id, self::FRESH, time() );
		}
		return (int) $id;
	}

	/**
	 * Status of a form: publish, draft, or fresh (created but never saved).
	 *
	 * @param int $id Form id.
	 * @return string
	 */
	public static function status( $id ) {
		$post = get_post( $id );
		if ( ! $post || self::POST_TYPE !== $post->post_type ) {
			return '';
		}
		if ( 'publish' === $post->post_status ) {
			return 'publish';
		}
		return get_post_meta( $id, self::FRESH, true ) ? 'fresh' : 'draft';
	}

	/**
	 * Publishes a form or keeps it as a draft.
	 *
	 * @param int    $id     Form id.
	 * @param string $status publish|draft.
	 */
	public static function set_status( $id, $status ) {
		$post = get_post( $id );
		if ( ! $post || self::POST_TYPE !== $post->post_type ) {
			return;
		}
		$target = 'draft' === $status ? 'draft' : 'publish';
		if ( $post->post_status !== $target ) {
			wp_update_post(
				array(
					'ID'          => $id,
					'post_status' => $target,
				)
			);
		}
		delete_post_meta( $id, self::FRESH );
	}

	/**
	 * Removes forms that were opened from a template or "start blank" but never saved.
	 */
	public static function purge_fresh() {
		$ids = get_posts(
			array(
				'post_type'      => self::POST_TYPE,
				'post_status'    => 'draft',
				'fields'         => 'ids',
				'posts_per_page' => 100,
				'meta_key'       => self::FRESH, // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_meta_key -- Small, admin-only cleanup.
			)
		);
		foreach ( $ids as $id ) {
			// The marker holds the time the form was opened (older forms stored 1: treat as old).
			if ( (int) get_post_meta( $id, self::FRESH, true ) < time() - 12 * HOUR_IN_SECONDS ) {
				wp_delete_post( $id, true );
			}
		}
	}


	/**
	 * Updates a form.
	 *
	 * @param int    $id     Form id.
	 * @param string $title  Title.
	 * @param array  $schema Schema.
	 * @return bool
	 */
	public static function update( $id, $title, $schema ) {
		$post = get_post( $id );
		if ( ! $post || self::POST_TYPE !== $post->post_type ) {
			return false;
		}
		wp_update_post(
			array(
				'ID'         => $id,
				'post_title' => sanitize_text_field( $title ),
			)
		);
		update_post_meta( $id, self::META, wp_slash( wp_json_encode( self::sanitize( $schema ) ) ) );
		return true;
	}

	/**
	 * Loads a form.
	 *
	 * @param int  $id         Form id.
	 * @param bool $any_status Also drafts (admin only; the site shows published forms).
	 * @return array|null { id, title, schema }
	 */
	public static function get( $id, $any_status = false ) {
		$post = get_post( absint( $id ) );
		if ( ! $post || self::POST_TYPE !== $post->post_type || ( 'publish' !== $post->post_status && ! ( $any_status && 'draft' === $post->post_status ) ) ) {
			return null;
		}
		$schema = json_decode( (string) get_post_meta( $post->ID, self::META, true ), true );
		$schema = is_array( $schema ) ? $schema : self::starter( 'register' );
		return array(
			'id'     => $post->ID,
			'title'  => $post->post_title,
			'schema' => self::with_defaults( $schema ),
		);
	}

	/**
	 * Every form.
	 *
	 * @return array
	 */
	public static function all() {
		$posts = get_posts(
			array(
				'post_type'      => self::POST_TYPE,
				'post_status'    => array( 'publish', 'draft' ),
				'posts_per_page' => 200,
				'orderby'        => 'date',
				'order'          => 'ASC',
			)
		);
		$out   = array();
		foreach ( $posts as $post ) {
			if ( get_post_meta( $post->ID, self::FRESH, true ) ) {
				continue;
			}
			$form  = self::get( $post->ID, true );
			$out[] = array(
				'id'        => $post->ID,
				'title'     => $post->post_title,
				'type'      => $form['schema']['type'],
				'fields'    => count( $form['schema']['fields'] ),
				'accent'    => $form['schema']['style']['accent'],
				'theme'     => $form['schema']['style']['theme'],
				'modified'  => mysql_to_rfc3339( $post->post_modified_gmt ) . 'Z',
				'status'    => $post->post_status,
				'shortcode' => '[memzu_' . ( 'login' === $form['schema']['type'] ? 'login' : 'register' ) . ' id="' . $post->ID . '"]',
			);
		}
		return $out;
	}

	/**
	 * Default form for a type.
	 *
	 * @param string $type register|login.
	 * @return int
	 */
	public static function default_id( $type ) {
		$ids = get_option( 'memzu_default_forms', array() );
		return isset( $ids[ $type ] ) ? absint( $ids[ $type ] ) : 0;
	}

	/**
	 * Default style values.
	 *
	 * @return array
	 */
	public static function style_defaults() {
		/**
		 * Form style options and their defaults. Extensions add their own.
		 *
		 * @param array $style Style.
		 */
		return (array) apply_filters(
			'memzu_form_style_defaults',
			array(
				'theme'        => 'clean',
				'accent'       => '',
				'radius'       => 12,
				'labels'       => 'top',
				'size'         => 'md',
				'button_width' => 'full',
				'card'         => true,
				'width'        => 460,
				'gap'          => 16,
				'animate'      => true,
				'icons'        => true,
				'align'        => 'center',
				'layout'       => 'card',
				'background'   => 'none',
				'panel_color'  => '',
				'side_badge'   => '',
				'side_title'   => '',
				'side_text'    => '',
				'side_points'  => '',
				'side_image'   => '',
				'side_quote'   => '',
				'side_author'  => '',
				'side_note'    => '',
				'side_icon'    => '',
				'side_brand'   => false,
				'side_stats'   => '',
				'panel_style'  => 'gradient',
				'page_mode'    => 'theme',
				'page_align'   => 'center',
				'page_color'   => '',
				'page_color2'  => '',
				'page_image'   => '',
				'page_overlay' => 35,
			)
		);
	}

	/**
	 * Icons a brand panel can show.
	 *
	 * @return string[]
	 */
	public static function panel_icons() {
		return array( 'sparkle', 'rocket', 'graduation', 'dumbbell', 'pulse', 'building', 'bag', 'heart', 'newspaper', 'mic', 'ticket', 'chart', 'briefcase', 'users', 'shield', 'crown', 'globe' );
	}

	/**
	 * Best full-page mode for a design: a small card floats on a backdrop ('full'),
	 * a split or banner design stretches edge to edge on its own ('fill').
	 *
	 * @param array $style Style settings.
	 * @return string
	 */
	public static function full_page_mode( $style ) {
		return ( empty( $style['layout'] ) || 'card' === $style['layout'] ) ? 'full' : 'fill';
	}

	/**
	 * Allowed layouts and backgrounds.
	 *
	 * @return array
	 */
	public static function layout_options() {
		return array(
			'layout'     => array( 'card', 'split', 'split_right', 'banner' ),
			'background' => array( 'none', 'soft', 'aurora', 'mesh', 'grid', 'dark', 'sunset', 'color', 'gradient', 'image' ),
			'page_mode'  => array( 'theme', 'full', 'fill' ),
			'page_align' => array( 'center', 'left', 'right' ),
		);
	}

	/**
	 * Default settings values.
	 *
	 * @return array
	 */
	public static function settings_defaults() {
		$defaults = array(
			'title'              => '',
			'subtitle'           => '',
			'submit_label'       => '',
			'success_message'    => '',
			'role'               => '',
			'approval'           => '',
			'redirect'           => '',
			'auto_login'         => 'inherit',
			'show_login_link'    => true,
			'show_register_link' => true,
			'show_lost_link'     => true,
			'show_remember'      => true,
			'show_password_rules' => true,
		);

		/**
		 * Default form settings; extensions add their own keys.
		 *
		 * @param array $defaults Defaults.
		 */
		return (array) apply_filters( 'memzu_form_settings_defaults', $defaults );
	}

	/**
	 * Fills missing keys.
	 *
	 * @param array $schema Schema.
	 * @return array
	 */
	public static function with_defaults( $schema ) {
		$schema['type']     = isset( $schema['type'] ) && 'login' === $schema['type'] ? 'login' : 'register';
		$schema['fields']   = isset( $schema['fields'] ) && is_array( $schema['fields'] ) ? array_values( $schema['fields'] ) : array();
		$schema['style']    = array_merge( self::style_defaults(), isset( $schema['style'] ) && is_array( $schema['style'] ) ? $schema['style'] : array() );
		$schema['settings'] = array_merge( self::settings_defaults(), isset( $schema['settings'] ) && is_array( $schema['settings'] ) ? $schema['settings'] : array() );
		return $schema;
	}

	/**
	 * Sanitizes a schema coming from the builder.
	 *
	 * @param array $schema Raw schema.
	 * @return array
	 */
	public static function sanitize( $schema ) {
		$schema = is_array( $schema ) ? $schema : array();
		$type   = isset( $schema['type'] ) && 'login' === $schema['type'] ? 'login' : 'register';
		$types  = Memzu_Fields::types();
		$fields = array();
		$names  = array();

		foreach ( isset( $schema['fields'] ) && is_array( $schema['fields'] ) ? $schema['fields'] : array() as $field ) {
			if ( ! is_array( $field ) || empty( $field['type'] ) || ! isset( $types[ $field['type'] ] ) ) {
				continue;
			}
			$clean = Memzu_Fields::sanitize_field( $field );
			// Only one of each core field, and unique meta names.
			if ( $clean['name'] ) {
				if ( isset( $names[ $clean['name'] ] ) ) {
					if ( ! empty( $types[ $clean['type'] ]['single'] ) ) {
						continue;
					}
					$clean['name'] .= '_' . substr( md5( $clean['id'] ), 0, 4 );
				}
				$names[ $clean['name'] ] = true;
			}
			$fields[] = $clean;
		}

		$style_in = isset( $schema['style'] ) && is_array( $schema['style'] ) ? $schema['style'] : array();
		$style    = self::style_defaults();
		foreach ( $style as $key => $default ) {
			if ( ! array_key_exists( $key, $style_in ) ) {
				continue;
			}
			$value = $style_in[ $key ];
			if ( is_bool( $default ) ) {
				$style[ $key ] = filter_var( $value, FILTER_VALIDATE_BOOLEAN );
			} elseif ( is_int( $default ) ) {
				$style[ $key ] = max( 0, min( 1200, (int) $value ) );
			} elseif ( in_array( $key, array( 'accent', 'panel_color', 'page_color', 'page_color2' ), true ) ) {
				$style[ $key ] = (string) sanitize_hex_color( $value );
			} elseif ( 'side_image' === $key || 'page_image' === $key ) {
				$style[ $key ] = esc_url_raw( (string) $value );
			} elseif ( in_array( $key, array( 'side_text', 'side_points', 'side_quote', 'side_stats' ), true ) ) {
				$style[ $key ] = sanitize_textarea_field( (string) $value );
			} elseif ( 0 === strpos( $key, 'side_' ) ) {
				$style[ $key ] = sanitize_text_field( (string) $value );
			} else {
				$style[ $key ] = sanitize_key( $value );
			}
		}
		$style['theme']  = in_array( $style['theme'], array( 'clean', 'soft', 'glass', 'bold', 'line', 'midnight' ), true ) ? $style['theme'] : 'clean';
		$style['labels'] = in_array( $style['labels'], array( 'top', 'floating', 'hidden' ), true ) ? $style['labels'] : 'top';
		$opts                = self::layout_options();
		$style['layout']     = in_array( $style['layout'], $opts['layout'], true ) ? $style['layout'] : 'card';
		$style['background'] = in_array( $style['background'], $opts['background'], true ) ? $style['background'] : 'none';
		$style['panel_style'] = in_array( $style['panel_style'], array( 'gradient', 'solid', 'pattern', 'light' ), true ) ? $style['panel_style'] : 'gradient';
		$style['side_icon']   = in_array( $style['side_icon'], self::panel_icons(), true ) ? $style['side_icon'] : '';
		$style['page_mode']  = in_array( $style['page_mode'], $opts['page_mode'], true ) ? $style['page_mode'] : 'theme';
		$style['page_align'] = in_array( $style['page_align'], $opts['page_align'], true ) ? $style['page_align'] : 'center';
		$style['page_overlay'] = min( 85, $style['page_overlay'] );

		$set_in   = isset( $schema['settings'] ) && is_array( $schema['settings'] ) ? $schema['settings'] : array();
		$settings = self::settings_defaults();
		foreach ( $settings as $key => $default ) {
			if ( ! array_key_exists( $key, $set_in ) ) {
				continue;
			}
			$value = $set_in[ $key ];
			if ( is_bool( $default ) ) {
				$settings[ $key ] = filter_var( $value, FILTER_VALIDATE_BOOLEAN );
			} elseif ( 'redirect' === $key ) {
				$settings[ $key ] = esc_url_raw( (string) $value );
			} elseif ( 'success_message' === $key ) {
				$settings[ $key ] = wp_kses_post( (string) $value );
			} elseif ( in_array( $key, array( 'role', 'approval', 'auto_login' ), true ) ) {
				$settings[ $key ] = sanitize_key( (string) $value );
			} else {
				$settings[ $key ] = sanitize_text_field( (string) $value );
			}
		}
		if ( $settings['role'] && ( ! get_role( $settings['role'] ) || 'administrator' === $settings['role'] ) ) {
			$settings['role'] = '';
		}
		if ( ! in_array( $settings['approval'], array( '', 'auto', 'email', 'admin', 'email_admin' ), true ) ) {
			$settings['approval'] = '';
		}

		return array(
			'type'     => $type,
			'fields'   => $fields,
			'style'    => $style,
			'settings' => $settings,
		);
	}

	/**
	 * Starter schema for new forms.
	 *
	 * @param string $type register|login|blank.
	 * @return array
	 */
	public static function starter( $type ) {
		$f = static function ( $type, $label, $extra = array() ) {
			return array_merge(
				array(
					'id'    => 'f' . substr( md5( $type . $label . wp_rand() ), 0, 8 ),
					'type'  => $type,
					'label' => $label,
				),
				$extra
			);
		};

		if ( 'login' === $type ) {
			return self::with_defaults(
				array(
					'type'     => 'login',
					'fields'   => array(
						$f( 'login_id', __( 'Username or email', 'memzu-membership' ), array( 'required' => true, 'placeholder' => __( 'you@example.com', 'memzu-membership' ) ) ),
						$f( 'login_password', __( 'Password', 'memzu-membership' ), array( 'required' => true ) ),
					),
					'settings' => array(
						'title'        => __( 'Welcome back', 'memzu-membership' ),
						'subtitle'     => __( 'Log in to continue to your account.', 'memzu-membership' ),
						'submit_label' => __( 'Log in', 'memzu-membership' ),
					),
				)
			);
		}

		if ( 'blank' === $type ) {
			return self::with_defaults(
				array(
					'type'     => 'register',
					'fields'   => array(
						$f( 'user_email', __( 'Email', 'memzu-membership' ), array( 'required' => true ) ),
						$f( 'user_pass', __( 'Password', 'memzu-membership' ), array( 'required' => true ) ),
					),
					'settings' => array(
						'title'        => __( 'Create your account', 'memzu-membership' ),
						'submit_label' => __( 'Sign up', 'memzu-membership' ),
					),
				)
			);
		}

		return self::with_defaults(
			array(
				'type'     => 'register',
				'fields'   => array(
					$f( 'first_name', __( 'First name', 'memzu-membership' ), array( 'width' => 'half', 'required' => true ) ),
					$f( 'last_name', __( 'Last name', 'memzu-membership' ), array( 'width' => 'half' ) ),
					$f( 'user_email', __( 'Email', 'memzu-membership' ), array( 'required' => true, 'placeholder' => __( 'you@example.com', 'memzu-membership' ) ) ),
					$f( 'user_pass', __( 'Password', 'memzu-membership' ), array( 'required' => true ) ),
				),
				'settings' => array(
					'title'        => __( 'Create your account', 'memzu-membership' ),
					'subtitle'     => __( 'It takes less than a minute.', 'memzu-membership' ),
					'submit_label' => __( 'Create account', 'memzu-membership' ),
				),
			)
		);
	}
}
