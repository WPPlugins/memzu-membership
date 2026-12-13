<?php
/**
 * Field types: catalog, sanitizing, rendering, validation and storage.
 *
 * @package Memzu
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Fields.
 */
class Memzu_Fields {

	/**
	 * Field catalog.
	 *
	 * Keys: label, group (account|profile|choice|advanced|layout|login), icon, single (only once per form),
	 * core (maps to a WP user field), forms (register|login|both).
	 *
	 * @return array
	 */
	public static function types() {
		static $types = null;
		if ( null !== $types ) {
			return $types;
		}
		$types = array(
			// Account.
			'user_login'        => array( 'label' => __( 'Username', 'memzu-membership' ), 'group' => 'account', 'icon' => 'at', 'single' => true, 'core' => true, 'forms' => 'register' ),
			'user_email'        => array( 'label' => __( 'Email', 'memzu-membership' ), 'group' => 'account', 'icon' => 'mail', 'single' => true, 'core' => true, 'forms' => 'register' ),
			'user_pass'         => array( 'label' => __( 'Password', 'memzu-membership' ), 'group' => 'account', 'icon' => 'lock', 'single' => true, 'core' => true, 'forms' => 'register' ),
			'user_pass_confirm' => array( 'label' => __( 'Confirm password', 'memzu-membership' ), 'group' => 'account', 'icon' => 'lockcheck', 'single' => true, 'core' => true, 'forms' => 'register' ),
			'first_name'        => array( 'label' => __( 'First name', 'memzu-membership' ), 'group' => 'account', 'icon' => 'user', 'single' => true, 'core' => true, 'forms' => 'register' ),
			'last_name'         => array( 'label' => __( 'Last name', 'memzu-membership' ), 'group' => 'account', 'icon' => 'user', 'single' => true, 'core' => true, 'forms' => 'register' ),
			'display_name'      => array( 'label' => __( 'Display name', 'memzu-membership' ), 'group' => 'account', 'icon' => 'idcard', 'single' => true, 'core' => true, 'forms' => 'register' ),
			'user_url'          => array( 'label' => __( 'Website', 'memzu-membership' ), 'group' => 'account', 'icon' => 'globe', 'single' => true, 'core' => true, 'forms' => 'register' ),
			'description'       => array( 'label' => __( 'Bio', 'memzu-membership' ), 'group' => 'account', 'icon' => 'text', 'single' => true, 'core' => true, 'forms' => 'register' ),
			'avatar'            => array( 'label' => __( 'Profile photo', 'memzu-membership' ), 'group' => 'account', 'icon' => 'camera', 'single' => true, 'core' => true, 'forms' => 'register' ),
			'plan'              => array( 'label' => __( 'Membership plan', 'memzu-membership' ), 'group' => 'account', 'icon' => 'crown', 'single' => true, 'core' => true, 'forms' => 'register' ),
			// Login.
			'login_id'          => array( 'label' => __( 'Username or email', 'memzu-membership' ), 'group' => 'login', 'icon' => 'user', 'single' => true, 'core' => true, 'forms' => 'login' ),
			'login_password'    => array( 'label' => __( 'Password', 'memzu-membership' ), 'group' => 'login', 'icon' => 'lock', 'single' => true, 'core' => true, 'forms' => 'login' ),
			// Custom inputs.
			'text'              => array( 'label' => __( 'Short text', 'memzu-membership' ), 'group' => 'profile', 'icon' => 'type', 'forms' => 'register' ),
			'textarea'          => array( 'label' => __( 'Paragraph', 'memzu-membership' ), 'group' => 'profile', 'icon' => 'text', 'forms' => 'register' ),
			'phone'             => array( 'label' => __( 'Phone', 'memzu-membership' ), 'group' => 'profile', 'icon' => 'phone', 'forms' => 'register' ),
		);

		/**
		 * Field types available in the form builder.
		 *
		 * @param array $types Types keyed by id.
		 */
		$types = (array) apply_filters( 'memzu_field_types', $types );
		return $types;
	}

	/**
	 * Types that do not collect input.
	 *
	 * @return string[]
	 */
	public static function layout_types() {
		return (array) apply_filters( 'memzu_layout_field_types', array() );
	}

	/**
	 * Types that only matter while signing up (not shown or saved on profiles).
	 *
	 * @return string[]
	 */
	public static function signup_only_types() {
		return (array) apply_filters( 'memzu_signup_only_field_types', array( 'user_login', 'user_pass', 'user_pass_confirm', 'plan' ) );
	}

	/**
	 * Core user fields that edit the WP user row/meta directly.
	 *
	 * @return string[]
	 */
	public static function user_columns() {
		return array( 'first_name', 'last_name', 'display_name', 'user_url', 'description' );
	}

	/**
	 * Cleans one field definition.
	 *
	 * @param array $field Raw field.
	 * @return array
	 */
	public static function sanitize_field( $field ) {
		$types = self::types();
		$type  = sanitize_key( $field['type'] );
		$meta  = $types[ $type ];
		$id    = isset( $field['id'] ) ? preg_replace( '/[^a-zA-Z0-9_]/', '', (string) $field['id'] ) : '';
		$id    = $id ? substr( $id, 0, 24 ) : 'f' . substr( md5( wp_rand() ), 0, 8 );

		$name = '';
		if ( ! empty( $meta['core'] ) ) {
			$name = $type;
		} elseif ( ! in_array( $type, self::layout_types(), true ) ) {
			$raw  = isset( $field['name'] ) && '' !== $field['name'] ? $field['name'] : ( isset( $field['label'] ) ? $field['label'] : $id );
			$name = substr( trim( preg_replace( '/[^a-z0-9_]+/', '_', strtolower( remove_accents( (string) $raw ) ) ), '_' ), 0, 40 );
			$name = $name ? $name : $id;
		}

		$out = array(
			'id'          => $id,
			'type'        => $type,
			'name'        => $name,
			'label'       => isset( $field['label'] ) ? sanitize_text_field( $field['label'] ) : $meta['label'],
			'placeholder' => isset( $field['placeholder'] ) ? sanitize_text_field( $field['placeholder'] ) : '',
			'help'        => isset( $field['help'] ) ? sanitize_text_field( $field['help'] ) : '',
			'required'    => ! empty( $field['required'] ) && filter_var( $field['required'], FILTER_VALIDATE_BOOLEAN ),
			'width'       => isset( $field['width'] ) && in_array( $field['width'], array( 'full', 'half', 'third' ), true ) ? $field['width'] : 'full',
			'default'     => isset( $field['default'] ) ? sanitize_text_field( $field['default'] ) : '',
			'maxlength'   => isset( $field['maxlength'] ) ? absint( $field['maxlength'] ) : 0,
			'content'     => isset( $field['content'] ) ? wp_kses_post( $field['content'] ) : '',
			'level'       => isset( $field['level'] ) && in_array( $field['level'], array( 'h2', 'h3', 'h4' ), true ) ? $field['level'] : 'h3',
			'max_size'    => isset( $field['max_size'] ) ? min( 20480, max( 50, absint( $field['max_size'] ) ) ) : 2048,
			'profile'     => isset( $field['profile'] ) ? filter_var( $field['profile'], FILTER_VALIDATE_BOOLEAN ) : true,
			'editable'    => isset( $field['editable'] ) ? filter_var( $field['editable'], FILTER_VALIDATE_BOOLEAN ) : true,
			'icon'        => isset( $field['icon'] ) ? filter_var( $field['icon'], FILTER_VALIDATE_BOOLEAN ) : true,
			'plans'       => isset( $field['plans'] ) ? memzu_int_list( $field['plans'] ) : array(),
			'options'     => array(),
		);

		if ( isset( $field['options'] ) && is_array( $field['options'] ) ) {
			foreach ( array_slice( $field['options'], 0, 100 ) as $opt ) {
				if ( is_array( $opt ) ) {
					$label = isset( $opt['label'] ) ? sanitize_text_field( $opt['label'] ) : '';
					$value = isset( $opt['value'] ) && '' !== $opt['value'] ? sanitize_text_field( $opt['value'] ) : $label;
				} else {
					$label = sanitize_text_field( (string) $opt );
					$value = $label;
				}
				if ( '' !== $label ) {
					$out['options'][] = array(
						'label' => $label,
						'value' => $value,
					);
				}
			}
		}

		/**
		 * Lets extensions keep their own keys on a field.
		 *
		 * @param array $out   Clean field.
		 * @param array $field Raw field.
		 */
		return (array) apply_filters( 'memzu_sanitize_field', $out, $field );
	}

	/* ------------------------------------------------------------------
	 * Rendering
	 * ------------------------------------------------------------------ */

	/**
	 * Renders a field.
	 *
	 * @param array $field   Field.
	 * @param array $context { values, context (register|profile|login), form_id }.
	 * @return string Safe HTML.
	 */
	public static function render( $field, $context = array() ) {
		$type    = $field['type'];
		$values  = isset( $context['values'] ) ? $context['values'] : array();
		$mode    = isset( $context['context'] ) ? $context['context'] : 'register';
		$value   = isset( $values[ $field['name'] ] ) ? $values[ $field['name'] ] : $field['default'];
		$input   = 'mz_' . $field['id'];
		$req     = $field['required'] && ! ( 'profile' === $mode && in_array( $type, array( 'user_pass', 'user_pass_confirm' ), true ) );
		$classes = array( 'mz-field', 'mz-field--' . $type, 'mz-w-' . $field['width'] );

		/**
		 * Full markup for a field type that renders itself (null = use the built-in markup).
		 *
		 * @param string|null $html    Markup.
		 * @param array       $field   Field.
		 * @param array       $context Render context.
		 */
		$custom = apply_filters( 'memzu_field_html', null, $field, $context );
		if ( null !== $custom ) {
			return (string) $custom;
		}

		$label_html = '<label class="mz-label" for="' . esc_attr( $input ) . '">' . esc_html( $field['label'] ) . ( $req ? ' <span class="mz-req" aria-hidden="true">*</span>' : '' ) . '</label>';
		$help_html  = $field['help'] ? '<p class="mz-help" id="' . esc_attr( $input ) . '_help">' . esc_html( $field['help'] ) . '</p>' : '';
		$common     = ' id="' . esc_attr( $input ) . '" name="' . esc_attr( $input ) . '"' . ( $req ? ' required aria-required="true"' : '' ) . ( $field['help'] ? ' aria-describedby="' . esc_attr( $input ) . '_help"' : '' );
		$ph         = $field['placeholder'] ? ' placeholder="' . esc_attr( $field['placeholder'] ) . '"' : ' placeholder=" "';
		$control    = '';
		$icon       = '';

		switch ( $type ) {
			case 'user_login':
				$icon    = 'user';
				$control = '<input type="text" autocomplete="username" autocapitalize="none" spellcheck="false" data-check="username"' . $common . $ph . ' value="' . esc_attr( $value ) . '"' . ( 'profile' === $mode ? ' disabled' : '' ) . '>';
				break;
			case 'login_id':
				$icon    = 'user';
				$control = '<input type="text" autocomplete="username" autocapitalize="none" spellcheck="false"' . $common . $ph . ' value="">';
				break;
			case 'user_email':
				$icon    = 'mail';
				$control = '<input type="email" autocomplete="' . ( 'user_email' === $type ? 'email' : 'off' ) . '"' . ( 'user_email' === $type && 'register' === $mode ? ' data-check="email"' : '' ) . $common . $ph . ' value="' . esc_attr( $value ) . '">';
				break;
			case 'user_pass':
			case 'login_password':
			case 'user_pass_confirm':
				$icon    = 'lock';
				$auto    = 'login_password' === $type ? 'current-password' : 'new-password';
				$control = '<input type="password" autocomplete="' . $auto . '"' . ( 'user_pass' === $type ? ' data-strength="1"' : '' ) . ( 'user_pass_confirm' === $type ? ' data-confirm="1"' : '' ) . $common . $ph . ' value="">'
					. '<button type="button" class="mz-reveal" aria-label="' . esc_attr__( 'Show password', 'memzu-membership' ) . '" data-label-show="' . esc_attr__( 'Show password', 'memzu-membership' ) . '" data-label-hide="' . esc_attr__( 'Hide password', 'memzu-membership' ) . '">' . memzu_icon( 'eye' ) . '</button>';
				break;
			case 'first_name':
			case 'last_name':
			case 'display_name':
			case 'text':
				$icon    = in_array( $type, array( 'first_name', 'last_name', 'display_name' ), true ) ? 'user' : '';
				$auto    = 'first_name' === $type ? 'given-name' : ( 'last_name' === $type ? 'family-name' : 'off' );
				$control = '<input type="text" autocomplete="' . $auto . '"' . ( $field['maxlength'] ? ' maxlength="' . absint( $field['maxlength'] ) . '"' : '' ) . $common . $ph . ' value="' . esc_attr( $value ) . '">';
				break;
			case 'user_url':
				$icon    = 'globe';
				$control = '<input type="url" inputmode="url"' . $common . $ph . ' value="' . esc_attr( $value ) . '">';
				break;
			case 'phone':
				$control = '<input type="tel" autocomplete="tel" inputmode="tel"' . $common . $ph . ' value="' . esc_attr( $value ) . '">';
				break;
			case 'description':
			case 'textarea':
				$control = '<textarea rows="4"' . ( $field['maxlength'] ? ' maxlength="' . absint( $field['maxlength'] ) . '"' : '' ) . $common . $ph . '>' . esc_textarea( $value ) . '</textarea>';
				break;
			case 'plan':
				$plans = Memzu_Plans::for_signup( $field['plans'] );
				if ( ! $plans ) {
					return '';
				}
				$chosen     = $value ? (string) $value : ( isset( $context['plan'] ) ? (string) $context['plan'] : (string) $plans[0]['id'] );
				$control    = '<div class="mz-plans-pick" role="radiogroup" aria-labelledby="' . esc_attr( $input ) . '_lbl">';
				foreach ( $plans as $plan ) {
					$oid      = $input . '_' . $plan['id'];
					$control .= '<label class="mz-plan-opt" for="' . esc_attr( $oid ) . '" style="--mz-plan:' . esc_attr( $plan['color'] ? $plan['color'] : 'var(--mz-accent)' ) . '"><input type="radio" id="' . esc_attr( $oid ) . '" name="' . esc_attr( $input ) . '" value="' . esc_attr( $plan['id'] ) . '"' . checked( $chosen, (string) $plan['id'], false ) . '>'
						. '<span class="mz-plan-opt__radio" aria-hidden="true"></span><span class="mz-plan-opt__body"><strong>' . esc_html( $plan['name'] ) . '</strong><small>' . esc_html( $plan['price_label'] ) . '</small></span>'
						. ( $plan['badge'] ? '<em class="mz-plan-opt__badge">' . esc_html( $plan['badge'] ) . '</em>' : '' ) . '</label>';
				}
				$control   .= '</div>';
				$label_html = '<span class="mz-label" id="' . esc_attr( $input ) . '_lbl">' . esc_html( $field['label'] ) . '</span>';
				break;
			case 'avatar':
				$accept     = 'image/jpeg,image/png,image/gif,image/webp';
				$preview    = '';
				if ( 'avatar' === $type && ! empty( $context['user_id'] ) ) {
					$preview = get_avatar_url( $context['user_id'], array( 'size' => 160 ) );
				}
				$control = '<div class="mz-drop' . ( 'avatar' === $type ? ' mz-drop--avatar' : '' ) . '" data-max="' . absint( $field['max_size'] ) . '">'
					. '<input type="file"' . ( $accept ? ' accept="' . esc_attr( $accept ) . '"' : '' ) . ' id="' . esc_attr( $input ) . '" name="' . esc_attr( $input ) . '"' . ( $req && ! $preview ? ' required' : '' ) . '>'
					. '<span class="mz-drop__preview"' . ( $preview ? ' style="background-image:url(' . esc_url( $preview ) . ')"' : '' ) . '>' . memzu_icon( 'upload' ) . '</span>'
					. '<span class="mz-drop__text"><strong>' . esc_html__( 'Choose a file', 'memzu-membership' ) . '</strong> ' . esc_html__( 'or drag it here', 'memzu-membership' ) . '<small>' . esc_html( sprintf( /* translators: %s: size */ __( 'Up to %s', 'memzu-membership' ), size_format( $field['max_size'] * KB_IN_BYTES ) ) ) . '</small></span></div>';
				break;
			default:
				/**
				 * Control markup for extra field types: array( control, label, icon ), or null to skip the field.
				 *
				 * @param array|null $parts Parts.
				 * @param array      $field Field.
				 * @param array      $args  value, input, required, common, placeholder, label, context.
				 */
				$parts = apply_filters(
					'memzu_field_control',
					null,
					$field,
					array(
						'value'       => $value,
						'input'       => $input,
						'required'    => $req,
						'common'      => $common,
						'placeholder' => $ph,
						'label'       => $label_html,
						'context'     => $context,
					)
				);
				if ( ! is_array( $parts ) || ! isset( $parts['control'] ) ) {
					return '';
				}
				$control    = $parts['control'];
				$label_html = isset( $parts['label'] ) ? $parts['label'] : $label_html;
				$icon       = isset( $parts['icon'] ) ? $parts['icon'] : '';
		}

		if ( 'profile' === $mode && 'user_login' === $type ) {
			$help_html = '<p class="mz-help">' . esc_html__( 'Usernames cannot be changed.', 'memzu-membership' ) . '</p>';
		}

		/**
		 * Whether a field shows its icon inside the box.
		 *
		 * @param bool  $show  Show.
		 * @param array $field Field.
		 */
		$has_icon = $icon && ! empty( $field['icon'] ) && apply_filters( 'memzu_field_has_icon', true, $field );
		$wrap     = '<div class="mz-control' . ( $has_icon ? ' has-icon' : '' ) . '">' . ( $has_icon ? '<span class="mz-control__icon">' . memzu_icon( $icon ) . '</span>' : '' ) . $control . '</div>';

		if ( 'user_pass' === $type && 'login' !== $mode ) {
			$wrap .= '<div class="mz-strength" aria-live="polite" data-min="' . absint( memzu_get( 'registration.min_strength', 2 ) ) . '"><div class="mz-strength__bars"><i></i><i></i><i></i><i></i></div><span class="mz-strength__label"></span></div>';
			if ( ! empty( $context['password_rules'] ) ) {
				$wrap .= '<ul class="mz-rules">'
					. '<li data-rule="len">' . memzu_icon( 'check' ) . esc_html__( 'At least 8 characters', 'memzu-membership' ) . '</li>'
					. '<li data-rule="case">' . memzu_icon( 'check' ) . esc_html__( 'Upper and lower case letters', 'memzu-membership' ) . '</li>'
					. '<li data-rule="num">' . memzu_icon( 'check' ) . esc_html__( 'A number or symbol', 'memzu-membership' ) . '</li>'
					. '</ul>';
			}
		}

		return '<div class="' . esc_attr( implode( ' ', $classes ) ) . '" data-field="' . esc_attr( $field['id'] ) . '" data-name="' . esc_attr( $field['name'] ) . '"' . self::attrs( $field ) . '>'
			. $label_html . $wrap . $help_html . '<p class="mz-error" role="alert" hidden></p></div>';
	}

	/**
	 * Extra attributes on a field wrapper (extensions add data attributes here).
	 *
	 * @param array $field Field.
	 * @return string Escaped attributes, each with a leading space.
	 */
	private static function attrs( $field ) {
		return (string) apply_filters( 'memzu_field_attributes', '', $field );
	}

	/**
	 * Reads and validates submitted values for a form.
	 *
	 * @param array $schema  Form schema.
	 * @param array $post    Unslashed POST data.
	 * @param array $context { context: register|profile, user_id }.
	 * @return array { values (by name), errors (by field id), files (by name => field) }
	 */
	public static function collect( $schema, $post, $context = array() ) {
		$mode    = isset( $context['context'] ) ? $context['context'] : 'register';
		$user_id = isset( $context['user_id'] ) ? absint( $context['user_id'] ) : 0;
		$by_id   = array();
		$fields  = array();

		foreach ( $schema['fields'] as $field ) {
			if ( in_array( $field['type'], self::layout_types(), true ) ) {
				continue;
			}
			$key = 'mz_' . $field['id'];
			$raw = isset( $post[ $key ] ) ? $post[ $key ] : '';
			if ( is_array( $raw ) ) {
				$raw = array_map( 'sanitize_text_field', array_map( 'strval', $raw ) );
			} elseif ( in_array( $field['type'], array( 'textarea', 'description' ), true ) ) {
				$raw = sanitize_textarea_field( (string) $raw );
			} elseif ( in_array( $field['type'], array( 'user_pass', 'user_pass_confirm', 'login_password' ), true ) ) {
				$raw = (string) $raw; // Passwords are never altered.
			} else {
				$raw = sanitize_text_field( (string) $raw );
			}
			$by_id[ $field['id'] ] = $raw;
			$fields[]              = $field;
		}

		$values = array();
		$errors = array();
		$files  = array();

		foreach ( $fields as $field ) {
			/**
			 * Whether a field counts for this submission (extensions can hide fields by rules).
			 *
			 * @param bool  $visible Visible.
			 * @param array $field   Field.
			 * @param array $by_id   Submitted values by field id.
			 */
			if ( ! apply_filters( 'memzu_field_visible', true, $field, $by_id ) ) {
				continue;
			}
			if ( 'profile' === $mode && ( empty( $field['editable'] ) || in_array( $field['type'], self::signup_only_types(), true ) ) ) {
				continue;
			}

			$type  = $field['type'];
			$value = $by_id[ $field['id'] ];
			$empty = is_array( $value ) ? ! array_filter( $value, 'strlen' ) : '' === trim( (string) $value );

			/**
			 * Validates an extra field type: array( value | error | file => true ), or null for built-in types.
			 *
			 * @param array|null $result Result.
			 * @param array      $field  Field.
			 * @param mixed      $value  Submitted value.
			 * @param array      $args   post, mode, user_id, empty.
			 */
			$custom = apply_filters(
				'memzu_collect_field',
				null,
				$field,
				$value,
				array(
					'post'    => $post,
					'mode'    => $mode,
					'user_id' => $user_id,
					'empty'   => $empty,
				)
			);
			if ( is_array( $custom ) ) {
				if ( ! empty( $custom['file'] ) ) {
					$files[ $field['name'] ] = $field;
				} elseif ( isset( $custom['error'] ) && '' !== $custom['error'] ) {
					$errors[ $field['id'] ] = $custom['error'];
				} elseif ( array_key_exists( 'value', $custom ) ) {
					$values[ $field['name'] ] = $custom['value'];
				}
				continue;
			}

			if ( 'avatar' === $type ) {
				$has_file = isset( $_FILES[ 'mz_' . $field['id'] ] ) && ! empty( $_FILES[ 'mz_' . $field['id'] ]['name'] ); // phpcs:ignore WordPress.Security.NonceVerification.Missing -- Nonce verified by the caller.
				if ( $has_file ) {
					$files[ $field['name'] ] = $field;
				} elseif ( $field['required'] && ! ( 'profile' === $mode && $user_id ) ) {
					$errors[ $field['id'] ] = __( 'Please choose a file.', 'memzu-membership' );
				}
				continue;
			}

			if ( $field['required'] && $empty ) {
				$errors[ $field['id'] ] = __( 'This field is required.', 'memzu-membership' );
				continue;
			}
			if ( $empty ) {
				$values[ $field['name'] ] = is_array( $value ) ? array() : '';
				continue;
			}

			$error = '';
			switch ( $type ) {
				case 'user_email':
					$value = sanitize_email( $value );
					if ( ! is_email( $value ) ) {
						$error = __( 'Please enter a valid email address.', 'memzu-membership' );
					}
					break;
				case 'user_login':
					$value = sanitize_user( $value, true );
					if ( strlen( $value ) < 3 || ! validate_username( $value ) ) {
						$error = __( 'Use at least 3 letters, numbers, dots, dashes or underscores.', 'memzu-membership' );
					} elseif ( in_array( strtolower( $value ), array_map( 'strtolower', (array) apply_filters( 'illegal_user_logins', array( 'admin', 'administrator', 'root' ) ) ), true ) ) { // phpcs:ignore WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedHooknameFound -- WordPress core filter.
						$error = __( 'This username is not allowed.', 'memzu-membership' );
					}
					break;
				case 'user_pass':
					if ( strlen( $value ) < 8 ) {
						$error = __( 'Use at least 8 characters.', 'memzu-membership' );
					} elseif ( self::strength( $value ) < (int) memzu_get( 'registration.min_strength', 2 ) ) {
						$error = __( 'Please choose a stronger password.', 'memzu-membership' );
					}
					break;
				case 'user_pass_confirm':
					$pass = '';
					foreach ( $fields as $other ) {
						if ( 'user_pass' === $other['type'] ) {
							$pass = $by_id[ $other['id'] ];
						}
					}
					if ( $pass !== $value ) {
						$error = __( 'The passwords do not match.', 'memzu-membership' );
					}
					break;
				case 'user_url':
					$value = esc_url_raw( preg_match( '#^https?://#i', $value ) ? $value : 'https://' . $value );
					if ( ! wp_http_validate_url( $value ) ) {
						$error = __( 'Please enter a valid link.', 'memzu-membership' );
					}
					break;
				case 'phone':
					if ( ! preg_match( '/^[0-9+()\-.\s]{5,25}$/', $value ) ) {
						$error = __( 'Please enter a valid phone number.', 'memzu-membership' );
					}
					break;
				case 'plan':
					$allowed = wp_list_pluck( Memzu_Plans::for_signup( $field['plans'] ), 'id' );
					if ( ! in_array( absint( $value ), array_map( 'absint', $allowed ), true ) ) {
						$error = __( 'Please choose a plan.', 'memzu-membership' );
					}
					$value = absint( $value );
					break;
			}

			if ( ! $error && $field['maxlength'] && is_string( $value ) && mb_strlen( $value ) > $field['maxlength'] ) {
				/* translators: %d: characters */
				$error = sprintf( __( 'Please keep it under %d characters.', 'memzu-membership' ), $field['maxlength'] );
			}
			if ( ! $error && is_string( $value ) && mb_strlen( $value ) > 5000 ) {
				$error = __( 'This text is too long.', 'memzu-membership' );
			}

			if ( $error ) {
				$errors[ $field['id'] ] = $error;
			} else {
				$values[ $field['name'] ] = $value;
			}
		}

		return array(
			'values' => $values,
			'errors' => $errors,
			'files'  => $files,
		);
	}

	/**
	 * Rough password strength score 0–4 (mirrors the front-end meter).
	 *
	 * @param string $pass Password.
	 * @return int
	 */
	public static function strength( $pass ) {
		$score = 0;
		$len   = strlen( $pass );
		if ( $len >= 8 ) {
			++$score;
		}
		if ( $len >= 12 ) {
			++$score;
		}
		if ( preg_match( '/[a-z]/', $pass ) && preg_match( '/[A-Z]/', $pass ) ) {
			++$score;
		}
		if ( preg_match( '/[0-9]/', $pass ) && preg_match( '/[^a-zA-Z0-9]/', $pass ) ) {
			++$score;
		} elseif ( preg_match( '/[0-9]|[^a-zA-Z0-9]/', $pass ) && $score < 4 ) {
			$score += 0.5;
		}
		return (int) min( 4, floor( $score ) );
	}

	/* ------------------------------------------------------------------
	 * Storage
	 * ------------------------------------------------------------------ */

	/**
	 * User meta key for a custom field.
	 *
	 * @param string $name Field name.
	 * @return string
	 */
	public static function meta_key( $name ) {
		return 'memzu_' . $name;
	}

	/**
	 * Saves collected custom values and uploads for a user.
	 *
	 * @param int   $user_id User.
	 * @param array $schema  Schema.
	 * @param array $values  Values by name.
	 * @param array $files   Uploads by name => field.
	 * @return array Errors by field id.
	 */
	public static function save( $user_id, $schema, $values, $files = array() ) {
		$core   = array_merge( self::user_columns(), self::signup_only_types(), array( 'user_email', 'login_id', 'login_password' ) );
		$update = array();

		foreach ( $schema['fields'] as $field ) {
			$name = $field['name'];
			if ( ! $name || ! array_key_exists( $name, $values ) || isset( $files[ $name ] ) || 'avatar' === $field['type'] ) {
				continue;
			}
			if ( in_array( $name, self::user_columns(), true ) ) {
				$update[ $name ] = $values[ $name ];
			} elseif ( ! in_array( $name, $core, true ) ) {
				update_user_meta( $user_id, self::meta_key( $name ), $values[ $name ] );
			}
		}

		if ( $update ) {
			$update['ID'] = $user_id;
			wp_update_user( $update );
		}

		$errors = array();
		foreach ( $files as $name => $field ) {
			$result = self::handle_upload( 'mz_' . $field['id'], $field, $user_id );
			if ( is_wp_error( $result ) ) {
				$errors[ $field['id'] ] = $result->get_error_message();
				continue;
			}
			if ( 'avatar' === $field['type'] ) {
				$old = (int) get_user_meta( $user_id, 'memzu_avatar', true );
				if ( $old && $old !== $result ) {
					wp_delete_attachment( $old, true );
				}
				update_user_meta( $user_id, 'memzu_avatar', $result );
			} else {
				update_user_meta( $user_id, self::meta_key( $name ), $result );
			}
		}
		return $errors;
	}

	/**
	 * Stores one uploaded file as a private attachment.
	 *
	 * @param string $key     $_FILES key.
	 * @param array  $field   Field.
	 * @param int    $user_id Owner.
	 * @return int|WP_Error Attachment id.
	 */
	public static function handle_upload( $key, $field, $user_id ) {
		// phpcs:disable WordPress.Security.NonceVerification.Missing -- Nonce verified by the caller.
		if ( ! isset( $_FILES[ $key ]['size'], $_FILES[ $key ]['name'] ) ) {
			return new WP_Error( 'memzu_upload', __( 'No file received.', 'memzu-membership' ) );
		}
		$size = absint( $_FILES[ $key ]['size'] );
		// phpcs:enable
		if ( $size > $field['max_size'] * KB_IN_BYTES ) {
			/* translators: %s: size */
			return new WP_Error( 'memzu_upload', sprintf( __( 'The file is larger than %s.', 'memzu-membership' ), size_format( $field['max_size'] * KB_IN_BYTES ) ) );
		}

		$images = array(
			'jpg|jpeg|jpe' => 'image/jpeg',
			'png'          => 'image/png',
			'gif'          => 'image/gif',
			'webp'         => 'image/webp',
		);
		$docs   = array(
			'pdf'  => 'application/pdf',
			'doc'  => 'application/msword',
			'docx' => 'application/vnd.openxmlformats-officedocument.wordprocessingml.document',
			'odt'  => 'application/vnd.oasis.opendocument.text',
			'txt'  => 'text/plain',
		);
		$accept = isset( $field['accept'] ) ? $field['accept'] : 'images';
		$mimes  = 'avatar' === $field['type'] || 'images' === $accept ? $images : ( 'documents' === $accept ? $docs : array_merge( $images, $docs, array( 'zip' => 'application/zip' ) ) );

		// Front-end uploads need these admin helpers, which WordPress loads only in the admin.
		if ( ! function_exists( 'wp_handle_upload' ) ) {
			require_once ABSPATH . 'wp-admin/includes/file.php';
		}
		if ( ! function_exists( 'wp_generate_attachment_metadata' ) ) {
			require_once ABSPATH . 'wp-admin/includes/image.php';
		}

		$upload = wp_handle_upload(
			$_FILES[ $key ], // phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized, WordPress.Security.NonceVerification.Missing -- wp_handle_upload validates the file array.
			array(
				'test_form' => false,
				'mimes'     => $mimes,
			)
		);
		if ( isset( $upload['error'] ) ) {
			return new WP_Error( 'memzu_upload', $upload['error'] );
		}

		$attachment_id = wp_insert_attachment(
			array(
				'post_mime_type' => $upload['type'],
				'post_title'     => sanitize_file_name( pathinfo( $upload['file'], PATHINFO_FILENAME ) ),
				'post_status'    => 'inherit',
				'post_author'    => $user_id,
			),
			$upload['file']
		);
		if ( is_wp_error( $attachment_id ) ) {
			return $attachment_id;
		}
		if ( 0 === strpos( $upload['type'], 'image/' ) ) {
			wp_update_attachment_metadata( $attachment_id, wp_generate_attachment_metadata( $attachment_id, $upload['file'] ) );
		}
		update_post_meta( $attachment_id, '_memzu_upload', $user_id );
		return (int) $attachment_id;
	}

	/**
	 * Current values for a user keyed by field name (for profile forms).
	 *
	 * @param int   $user_id User.
	 * @param array $schema  Schema.
	 * @return array
	 */
	public static function user_values( $user_id, $schema ) {
		$user   = get_userdata( $user_id );
		$values = array();
		if ( ! $user ) {
			return $values;
		}
		foreach ( $schema['fields'] as $field ) {
			$name = $field['name'];
			if ( ! $name ) {
				continue;
			}
			if ( 'user_email' === $name || 'user_login' === $name || 'display_name' === $name || 'user_url' === $name ) {
				$values[ $name ] = $user->$name;
			} elseif ( in_array( $name, array( 'first_name', 'last_name', 'description' ), true ) ) {
				$values[ $name ] = get_user_meta( $user_id, $name, true );
			} else {
				$values[ $name ] = get_user_meta( $user_id, self::meta_key( $name ), true );
			}
		}
		return $values;
	}

	/**
	 * Human readable value of a field (profiles, admin, exports).
	 *
	 * @param array $field Field.
	 * @param mixed $value Stored value.
	 * @return string Plain text.
	 */
	public static function display( $field, $value ) {
		if ( is_array( $value ) ) {
			$labels = array();
			foreach ( $value as $v ) {
				$labels[] = self::option_label( $field, $v );
			}
			return implode( ', ', $labels );
		}
		if ( '' === (string) $value ) {
			return '';
		}
		/**
		 * Readable value for extra field types.
		 *
		 * @param string $text  Text.
		 * @param array  $field Field.
		 * @param mixed  $value Stored value.
		 */
		return (string) apply_filters( 'memzu_field_display', (string) $value, $field, $value );
	}

	/**
	 * Label for an option value.
	 *
	 * @param array  $field Field.
	 * @param string $value Value.
	 * @return string
	 */
	public static function option_label( $field, $value ) {
		foreach ( $field['options'] as $opt ) {
			if ( (string) $opt['value'] === (string) $value ) {
				return $opt['label'];
			}
		}
		return (string) $value;
	}

	/**
	 * Custom profile fields across all registration forms (for profiles and the admin).
	 *
	 * @return array Fields keyed by name.
	 */
	public static function profile_fields() {
		static $cache = null;
		if ( null !== $cache ) {
			return $cache;
		}
		$cache = array();
		$skip  = array_merge( self::signup_only_types(), array( 'user_email', 'avatar', 'first_name', 'last_name', 'display_name' ) );
		foreach ( Memzu_Forms::all() as $form ) {
			if ( 'register' !== $form['type'] ) {
				continue;
			}
			$full = Memzu_Forms::get( $form['id'] );
			foreach ( $full['schema']['fields'] as $field ) {
				if ( $field['name'] && ! in_array( $field['type'], $skip, true ) && ! in_array( $field['type'], self::layout_types(), true ) && ! isset( $cache[ $field['name'] ] ) ) {
					$cache[ $field['name'] ] = $field;
				}
			}
		}
		return $cache;
	}

}
