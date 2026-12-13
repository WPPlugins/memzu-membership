<?php
/**
 * Shortcodes, form rendering and front-end assets.
 *
 * @package Memzu
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Front-end.
 */
class Memzu_Frontend {

	/**
	 * Whether assets were enqueued.
	 *
	 * @var bool
	 */
	private static $enqueued = false;

	/**
	 * Hooks.
	 */
	public static function init() {
		add_action( 'init', array( 'Memzu_Forms', 'register_post_type' ), 5 );
		add_action( 'init', array( __CLASS__, 'shortcodes' ) );
		add_action( 'wp_enqueue_scripts', array( __CLASS__, 'register_assets' ), 5 );
		add_action( 'wp_enqueue_scripts', array( __CLASS__, 'maybe_enqueue' ), 20 );
		add_filter( 'body_class', array( __CLASS__, 'body_class' ) );
		add_filter( 'template_include', array( __CLASS__, 'full_page_template' ), 99 );
	}

	/**
	 * Registers shortcodes.
	 */
	public static function shortcodes() {
		add_shortcode( 'memzu_register', array( __CLASS__, 'register_shortcode' ) );
		add_shortcode( 'memzu_login', array( __CLASS__, 'login_shortcode' ) );
		add_shortcode( 'memzu_account', array( __CLASS__, 'account_shortcode' ) );
		add_shortcode( 'memzu_plans', array( __CLASS__, 'plans_shortcode' ) );
		add_shortcode( 'memzu_checkout', array( __CLASS__, 'checkout_shortcode' ) );
		add_shortcode( 'memzu_restrict', array( 'Memzu_Restrict', 'shortcode' ) );
		add_shortcode( 'memzu_logout', array( __CLASS__, 'logout_shortcode' ) );
		add_shortcode( 'memzu_user', array( __CLASS__, 'user_shortcode' ) );
	}

	/**
	 * Registers scripts and styles.
	 */
	public static function register_assets() {
		wp_register_script( 'memzu-motion', MEMZU_URL . 'resources/vendor/motion/motion.js', array(), '11.18.2', true );
		wp_register_style( 'memzu-front', MEMZU_URL . 'resources/css/front.css', array(), MEMZU_VERSION );
		wp_register_script( 'memzu-front', MEMZU_URL . 'resources/js/front.js', array( 'memzu-motion' ), MEMZU_VERSION, true );
	}

	/**
	 * Loads assets early on pages that clearly need them (avoids a flash of unstyled forms).
	 */
	public static function maybe_enqueue() {
		$post = get_post();
		if ( ! is_singular() || ! $post ) {
			return;
		}
		$pages = array_map( 'absint', (array) memzu_get( 'general.pages', array() ) );
		if ( in_array( $post->ID, $pages, true ) || false !== strpos( $post->post_content, '[memzu_' ) || false !== strpos( $post->post_content, '<!-- wp:memzu/' ) || Memzu_Restrict::settings_for( $post->ID ) ) {
			self::enqueue();
		}
	}

	/**
	 * Enqueues front-end assets (safe to call from shortcodes).
	 */
	public static function enqueue() {
		if ( self::$enqueued ) {
			return;
		}
		if ( ! wp_script_is( 'memzu-front', 'registered' ) ) {
			self::register_assets();
		}
		self::$enqueued = true;
		wp_enqueue_style( 'memzu-front' );
		wp_add_inline_style( 'memzu-front', memzu_brand_css() );
		wp_enqueue_script( 'memzu-front' );
		wp_localize_script(
			'memzu-front',
			'MEMZU',
			/**
			 * Data for the front-end script.
			 *
			 * @param array $data Data.
			 */
			apply_filters(
				'memzu_front_data',
				array(
				'ajax'     => admin_url( 'admin-ajax.php' ),
				'nonce'    => wp_create_nonce( 'memzu_public' ),
				'account'  => is_user_logged_in() ? wp_create_nonce( 'memzu_account' ) : '',
				'checkout' => is_user_logged_in() ? wp_create_nonce( 'memzu_checkout' ) : '',
				'motion'   => (bool) memzu_get( 'general.motion', true ),
				'minScore' => (int) memzu_get( 'registration.min_strength', 2 ),
				'i18n'     => array(
					'strength'   => array(
						__( 'Too weak', 'memzu-membership' ),
						__( 'Weak', 'memzu-membership' ),
						__( 'Okay', 'memzu-membership' ),
						__( 'Strong', 'memzu-membership' ),
						__( 'Excellent', 'memzu-membership' ),
					),
					'required'   => __( 'This field is required.', 'memzu-membership' ),
					'email'      => __( 'Please enter a valid email address.', 'memzu-membership' ),
					'mismatch'   => __( 'The passwords do not match.', 'memzu-membership' ),
					'taken'      => __( 'Already taken', 'memzu-membership' ),
					'available'  => __( 'Available', 'memzu-membership' ),
					'emailTaken' => __( 'This email already has an account', 'memzu-membership' ),
					'try'        => __( 'Try:', 'memzu-membership' ),
					'network'    => __( 'Connection problem. Please try again.', 'memzu-membership' ),
					'working'    => __( 'Working…', 'memzu-membership' ),
					'tooBig'     => __( 'This file is too large.', 'memzu-membership' ),
					'show'       => __( 'Show password', 'memzu-membership' ),
					'hide'       => __( 'Hide password', 'memzu-membership' ),
					'confirm'    => __( 'Are you sure?', 'memzu-membership' ),
					'capsLock'   => __( 'Caps Lock is on', 'memzu-membership' ),
					'copied'     => __( 'Copied', 'memzu-membership' ),
				),
				)
			)
		);
		/**
		 * Front-end assets are on the page.
		 */
		do_action( 'memzu_front_enqueued' );
	}

	/**
	 * Body class on plugin pages.
	 *
	 * @param array $classes Classes.
	 * @return array
	 */
	public static function body_class( $classes ) {
		$pages = array_map( 'absint', (array) memzu_get( 'general.pages', array() ) );
		if ( is_page() && in_array( get_queried_object_id(), $pages, true ) ) {
			$classes[] = 'memzu-page';
			$key       = array_search( get_queried_object_id(), $pages, true );
			$classes[] = 'memzu-page-' . sanitize_html_class( (string) $key );
		}
		return $classes;
	}

	/**
	 * Style attribute + classes for a form wrapper.
	 *
	 * @param array $style Style settings.
	 * @return array { class, style }
	 */
	public static function wrap_attrs( $style ) {
		$accent  = $style['accent'] ? $style['accent'] : '';
		$classes = array(
			'mz-ui',
			'mz-form-wrap',
			'mz-theme-' . $style['theme'],
			'mz-labels-' . $style['labels'],
			'mz-size-' . $style['size'],
			'mz-btn-' . $style['button_width'],
			'mz-align-' . $style['align'],
			$style['card'] ? 'mz-has-card' : 'mz-no-card',
			$style['animate'] ? 'mz-animate' : 'mz-static',
			'mz-layout-' . ( isset( $style['layout'] ) ? $style['layout'] : 'card' ),
			'mz-bg-' . ( isset( $style['background'] ) && ! self::fills_page( $style ) ? $style['background'] : 'none' ),
		);
		$css     = '--mz-radius:' . absint( $style['radius'] ) . 'px;--mz-gap:' . absint( $style['gap'] ) . 'px;--mz-width:' . max( 280, absint( $style['width'] ) ) . 'px;';
		if ( $accent ) {
			$css .= '--mz-accent:' . $accent . ';';
		}
		if ( ! empty( $style['panel_color'] ) ) {
			$css .= '--mz-panel:' . $style['panel_color'] . ';';
		}
		$css .= self::background_vars( $style );
		if ( self::is_dark_background( $style ) ) {
			$classes[] = 'mz-bg-tone-dark';
		}
		return array(
			'class' => implode( ' ', $classes ),
			'style' => $css,
		);
	}

	/**
	 * CSS variables for the custom color, gradient and image backgrounds.
	 *
	 * @param array $style Style settings.
	 * @return string
	 */
	public static function background_vars( $style ) {
		$css = '';
		if ( ! empty( $style['page_color'] ) ) {
			$css .= '--mz-page:' . $style['page_color'] . ';';
		}
		if ( ! empty( $style['page_color2'] ) ) {
			$css .= '--mz-page2:' . $style['page_color2'] . ';';
		}
		if ( ! empty( $style['page_image'] ) ) {
			$css .= '--mz-page-img:url("' . esc_url( $style['page_image'] ) . '");';
		}
		if ( isset( $style['page_overlay'] ) ) {
			$css .= '--mz-page-ov:' . ( absint( $style['page_overlay'] ) / 100 ) . ';';
		}
		return $css;
	}

	/**
	 * Whether the design stretches edge to edge over the whole page (it then needs no background).
	 *
	 * @param array $style Style settings.
	 * @return bool
	 */
	public static function fills_page( $style ) {
		return isset( $style['page_mode'] ) && 'fill' === $style['page_mode'];
	}

	/**
	 * Whether the chosen background is dark (so text on it should be light).
	 *
	 * @param array $style Style settings.
	 * @return bool
	 */
	public static function is_dark_background( $style ) {
		$bg = isset( $style['background'] ) && ! self::fills_page( $style ) ? $style['background'] : 'none';
		if ( 'dark' === $bg || 'image' === $bg ) {
			return true;
		}
		if ( 'color' === $bg || 'gradient' === $bg ) {
			$colors = array_filter( array( $style['page_color'] ? $style['page_color'] : '#f4f5f8', 'gradient' === $bg ? ( $style['page_color2'] ? $style['page_color2'] : '#e0e7ff' ) : '' ) );
			$sum    = 0;
			foreach ( $colors as $hex ) {
				$hex  = ltrim( $hex, '#' );
				$hex  = 3 === strlen( $hex ) ? $hex[0] . $hex[0] . $hex[1] . $hex[1] . $hex[2] . $hex[2] : $hex;
				$sum += ( 0.2126 * hexdec( substr( $hex, 0, 2 ) ) + 0.7152 * hexdec( substr( $hex, 2, 2 ) ) + 0.0722 * hexdec( substr( $hex, 4, 2 ) ) ) / 255;
			}
			return $sum / count( $colors ) < 0.55;
		}
		return false;
	}

	/**
	 * Style of the form that takes over the whole page, if the current page holds one.
	 *
	 * @return array|null
	 */
	public static function full_page_style() {
		static $found = false;
		if ( false !== $found ) {
			return $found;
		}
		$found = null;
		if ( ! is_singular() || post_password_required() ) {
			return $found;
		}
		$on_page = Memzu_Placement::forms_on_page( get_queried_object_id() );
		foreach ( array( 'login', 'register' ) as $type ) {
			foreach ( $on_page[ $type ] as $form_id ) {
				$form = $form_id ? Memzu_Forms::get( $form_id ) : null;
				if ( $form && in_array( $form['schema']['style']['page_mode'], array( 'full', 'fill' ), true ) ) {
					$found = $form['schema']['style'];
					return $found;
				}
			}
		}
		return $found;
	}

	/**
	 * Uses Memzu's own blank page when a form is set to design the whole page.
	 *
	 * @param string $template Theme template.
	 * @return string
	 */
	public static function full_page_template( $template ) {
		if ( is_admin() || ! self::full_page_style() ) {
			return $template;
		}
		self::enqueue();
		return MEMZU_PATH . 'templates/full-page.php';
	}

	/**
	 * Opening markup of the full-width section that sits between the theme's header and footer.
	 *
	 * @param array $style Style settings.
	 * @return string
	 */
	public static function full_page_open( $style ) {
		$attrs   = self::wrap_attrs( $style );
		$fill    = self::fills_page( $style );
		$classes = array( 'mz-ui', 'mz-fullpage', $fill ? 'mz-fp-fill' : 'mz-fp-' . $style['page_align'], 'mz-bg-' . ( $fill ? 'none' : $style['background'] ), 'mz-theme-' . $style['theme'] );
		if ( ! $fill && self::is_dark_background( $style ) ) {
			$classes[] = 'mz-bg-tone-dark';
		}
		return '<section class="' . esc_attr( implode( ' ', $classes ) ) . '" style="' . esc_attr( $attrs['style'] ) . '">'
			. '<span class="mz-backdrop" aria-hidden="true"><i></i><i></i><i></i></span>'
			. '<div class="mz-fp-main">';
	}

	/**
	 * Closing markup of the full-width section.
	 *
	 * @return string
	 */
	public static function full_page_close() {
		return '</div></section>';
	}

	/**
	 * Renders a registration or login form.
	 *
	 * @param int   $form_id Form.
	 * @param array $args    redirect, plan, preview (bool), compact.
	 * @return string
	 */
	public static function render_form( $form_id, $args = array() ) {
		$form = Memzu_Forms::get( $form_id );
		if ( ! $form && current_user_can( MEMZU_CAP ) && in_array( Memzu_Forms::status( $form_id ), array( 'draft', 'fresh' ), true ) ) {
			return '<p class="mz-ui mz-empty">' . esc_html__( 'Memzu: this form is a draft, so visitors do not see it. Open it in Memzu → Forms and save it to publish.', 'memzu-membership' ) . '</p>';
		}
		if ( ! $form ) {
			return current_user_can( MEMZU_CAP ) ? '<p class="mz-ui mz-empty">' . esc_html__( 'Memzu: this form no longer exists. Pick another one in the shortcode.', 'memzu-membership' ) . '</p>' : '';
		}
		self::enqueue();

		$schema   = $form['schema'];
		$type     = $schema['type'];
		$settings = $schema['settings'];
		$attrs    = self::wrap_attrs( $schema['style'] );
		/**
		 * The form's fields in sections. One section unless an extension splits the form.
		 * A section: title, fields, hidden (bool).
		 *
		 * @param array $sections Sections.
		 * @param array $schema   Form schema.
		 */
		$sections = (array) apply_filters(
			'memzu_form_sections',
			array(
				array(
					'title'  => '',
					'fields' => $schema['fields'],
				),
			),
			$schema
		);
		$preview  = ! empty( $args['preview'] );
		$plan     = isset( $args['plan'] ) ? $args['plan'] : '';
		$plan_obj = $plan ? Memzu_Plans::find( $plan ) : null;

		$title = $settings['title'] ? $settings['title'] : ( 'login' === $type ? __( 'Welcome back', 'memzu-membership' ) : __( 'Create your account', 'memzu-membership' ) );

		$field_ctx = array(
			'context'        => 'login' === $type ? 'login' : 'register',
			'plan'           => $plan_obj ? $plan_obj['id'] : '',
			'redirect'       => isset( $args['redirect'] ) ? $args['redirect'] : '',
			'password_rules' => $settings['show_password_rules'],
		);

		/**
		 * Extra markup around the fields: top (above the fields), bottom (under the button),
		 * skip (field ids that the extension prints itself).
		 *
		 * @param array  $extras    top, bottom, skip.
		 * @param string $type      Form type.
		 * @param array  $schema    Form schema.
		 * @param array  $field_ctx Field context.
		 */
		$extras = wp_parse_args(
			(array) apply_filters(
				'memzu_form_extras',
				array(
					'top'    => '',
					'bottom' => '',
					'skip'   => array(),
				),
				$type,
				$schema,
				$field_ctx
			),
			array(
				'top'    => '',
				'bottom' => '',
				'skip'   => array(),
			)
		);

		ob_start();
		?>
		<div class="<?php echo esc_attr( $attrs['class'] ); ?>" style="<?php echo esc_attr( $attrs['style'] ); ?>">
			<?php if ( 'none' !== $schema['style']['background'] ) : ?>
				<span class="mz-backdrop" aria-hidden="true"><i></i><i></i><i></i></span>
			<?php endif; ?>
			<div class="mz-shell">
			<?php echo self::side_panel( $schema['style'] ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Escaped inside. ?>
			<div class="mz-main">
			<?php echo self::banner( $schema['style'] ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Escaped inside. ?>
			<form class="mz-form" data-type="<?php echo esc_attr( $type ); ?>" data-form="<?php echo absint( $form['id'] ); ?>" novalidate<?php echo 'register' === $type ? ' enctype="multipart/form-data"' : ''; ?><?php echo $preview ? ' data-preview="1"' : ''; ?>>
				<span class="mz-form__glow" aria-hidden="true"></span>
				<?php if ( $title || $settings['subtitle'] ) : ?>
					<header class="mz-form__head">
						<?php if ( $title ) : ?>
							<h2 class="mz-form__title"><?php echo esc_html( $title ); ?></h2>
						<?php endif; ?>
						<?php if ( $settings['subtitle'] ) : ?>
							<p class="mz-form__sub"><?php echo esc_html( $settings['subtitle'] ); ?></p>
						<?php endif; ?>
						<?php if ( $plan_obj && 'register' === $type ) : ?>
							<p class="mz-form__plan"><?php memzu_the_icon( 'crown' ); ?> <?php echo esc_html( sprintf( /* translators: 1: plan, 2: price */ __( 'Joining %1$s · %2$s', 'memzu-membership' ), $plan_obj['name'], $plan_obj['price_label'] ) ); ?></p>
						<?php endif; ?>
					</header>
				<?php endif; ?>

				<?php echo $extras['top']; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Built from escaped parts by the extension. ?>

				<?php
				/**
				 * Prints markup above the fields.
				 *
				 * @param array $sections Sections.
				 * @param array $schema   Form schema.
				 */
				do_action( 'memzu_form_before_sections', $sections, $schema );
				?>

				<div class="mz-alert" role="alert" hidden></div>

				<div class="mz-steps">
					<?php foreach ( $sections as $i => $section ) : ?>
						<section class="mz-step<?php echo 0 === $i ? ' is-active' : ''; ?>" data-step="<?php echo absint( $i ); ?>"<?php echo empty( $section['hidden'] ) ? '' : ' hidden'; ?>>
							<div class="mz-grid">
								<?php
								foreach ( $section['fields'] as $field ) {
									if ( in_array( $field['id'], (array) $extras['skip'], true ) ) {
										continue;
									}
									echo Memzu_Fields::render( $field, $field_ctx ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Escaped inside render().
								}
								?>
							</div>
						</section>
					<?php endforeach; ?>
				</div>

				<?php if ( 'login' === $type && ( $settings['show_remember'] || $settings['show_lost_link'] ) ) : ?>
					<div class="mz-form__row">
						<?php if ( $settings['show_remember'] ) : ?>
							<label class="mz-check mz-check--sm"><input type="checkbox" name="memzu_remember" value="1"<?php checked( memzu_get( 'login.remember_default', true ) ); ?>><span class="mz-check__box" aria-hidden="true"><?php memzu_the_icon( 'check' ); ?></span><span class="mz-check__text"><?php esc_html_e( 'Keep me logged in', 'memzu-membership' ); ?></span></label>
						<?php endif; ?>
						<?php if ( $settings['show_lost_link'] ) : ?>
							<a class="mz-link" href="<?php echo esc_url( memzu_page_url( 'login', array( 'memzu_action' => 'lost' ) ) ); ?>"><?php esc_html_e( 'Forgot password?', 'memzu-membership' ); ?></a>
						<?php endif; ?>
					</div>
				<?php endif; ?>

				<?php
				/**
				 * Prints extra markup inside a public form, before the buttons.
				 *
				 * @param string $type Form type.
				 */
				do_action( 'memzu_form_protection', $type );
				?>

				<div class="mz-form__actions">
					<?php
					/**
					 * Prints buttons before the submit button (for example Back and Continue).
					 *
					 * @param array $sections Sections.
					 * @param array $schema   Form schema.
					 */
					do_action( 'memzu_form_buttons', $sections, $schema );
					?>
					<button type="submit" class="mz-btn mz-btn--primary mz-submit"<?php echo apply_filters( 'memzu_form_submit_hidden', false, $sections ) ? ' hidden' : ''; ?>>
						<span class="mz-btn__label"><?php echo esc_html( $settings['submit_label'] ? $settings['submit_label'] : ( 'login' === $type ? __( 'Log in', 'memzu-membership' ) : __( 'Create account', 'memzu-membership' ) ) ); ?></span>
						<span class="mz-btn__spinner" aria-hidden="true"></span>
						<span class="mz-btn__check" aria-hidden="true"><svg viewBox="0 0 24 24"><path d="M5 12.5l4.5 4.5L19 7.5"/></svg></span>
					</button>
				</div>

				<?php
				echo $extras['bottom']; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Built from escaped parts by the extension.
				$links = array();
				if ( 'login' === $type && $settings['show_register_link'] && memzu_get( 'registration.open', true ) ) {
					$links[] = esc_html__( 'New here?', 'memzu-membership' ) . ' <a class="mz-link" href="' . esc_url( memzu_page_url( 'register' ) ) . '">' . esc_html__( 'Create an account', 'memzu-membership' ) . '</a>';
				}
				if ( 'register' === $type && $settings['show_login_link'] ) {
					$links[] = esc_html__( 'Already a member?', 'memzu-membership' ) . ' <a class="mz-link" href="' . esc_url( memzu_page_url( 'login' ) ) . '">' . esc_html__( 'Log in', 'memzu-membership' ) . '</a>';
				}
				if ( $links ) :
					?>
					<p class="mz-form__foot"><?php echo wp_kses_post( implode( ' · ', $links ) ); ?></p>
				<?php endif; ?>

				<input type="hidden" name="action" value="<?php echo 'login' === $type ? 'memzu_login' : 'memzu_register'; ?>">
				<input type="hidden" name="memzu_form" value="<?php echo absint( $form['id'] ); ?>">
				<input type="hidden" name="memzu_nonce" value="<?php echo esc_attr( wp_create_nonce( 'memzu_form_' . $form['id'] ) ); ?>">
				<input type="hidden" name="memzu_ts" value="<?php echo esc_attr( Memzu_Registration::time_token() ); ?>">
				<?php if ( ! empty( $args['redirect'] ) ) : ?>
					<input type="hidden" name="redirect_to" value="<?php echo esc_url( $args['redirect'] ); ?>">
				<?php endif; ?>
				<?php if ( $plan_obj ) : ?>
					<input type="hidden" name="memzu_plan" value="<?php echo absint( $plan_obj['id'] ); ?>">
				<?php endif; ?>
				<?php
				/**
				 * Prints hidden fields at the end of a public form.
				 *
				 * @param string $type Form type.
				 */
				do_action( 'memzu_form_hidden_fields', $type );
				?>
			</form>

			<?php if ( 'register' === $type ) : ?>
				<div class="mz-success" hidden>
					<div class="mz-success__badge" aria-hidden="true"><svg viewBox="0 0 52 52"><circle cx="26" cy="26" r="24"/><path d="M15 27l7 7 15-15"/></svg></div>
					<h3 class="mz-success__title"></h3>
					<p class="mz-success__text"></p>
					<div class="mz-success__actions"></div>
				</div>
			<?php endif; ?>
			</div>
			</div>
		</div>
		<?php
		return (string) ob_get_clean();
	}

	/**
	 * Brand panel for split layouts.
	 *
	 * @param array $style Style.
	 * @return string Safe HTML.
	 */
	public static function side_panel( $style ) {
		if ( ! in_array( $style['layout'], array( 'split', 'split_right' ), true ) ) {
			return '';
		}
		$html = '<aside class="mz-side mz-panel-' . esc_attr( $style['panel_style'] ) . '">' . self::panel_top( $style ) . '<div class="mz-side__inner">';
		if ( $style['side_badge'] ) {
			$html .= '<span class="mz-side__badge">' . esc_html( $style['side_badge'] ) . '</span>';
		}
		if ( $style['side_title'] ) {
			$html .= '<h3 class="mz-side__title">' . esc_html( $style['side_title'] ) . '</h3>';
		}
		if ( $style['side_text'] ) {
			$html .= '<p class="mz-side__text">' . esc_html( $style['side_text'] ) . '</p>';
		}
		$points = array_filter( array_map( 'trim', explode( "\n", (string) $style['side_points'] ) ) );
		if ( $points ) {
			$html .= '<ul class="mz-side__points">';
			foreach ( $points as $point ) {
				$html .= '<li>' . memzu_icon( 'check' ) . '<span>' . esc_html( $point ) . '</span></li>';
			}
			$html .= '</ul>';
		}
		if ( $style['side_image'] ) {
			$html .= '<img class="mz-side__image" src="' . esc_url( $style['side_image'] ) . '" alt="" loading="lazy">';
		}
		$html .= '</div>';

		$foot  = '';
		$stats = self::panel_stats( $style['side_stats'] );
		if ( $stats ) {
			$foot .= '<dl class="mz-side__stats">';
			foreach ( $stats as $stat ) {
				$foot .= '<div><dt>' . esc_html( $stat[0] ) . '</dt><dd>' . esc_html( $stat[1] ) . '</dd></div>';
			}
			$foot .= '</dl>';
		}
		if ( $style['side_quote'] ) {
			$foot .= '<figure class="mz-side__quote"><span class="mz-side__stars" aria-label="' . esc_attr__( '5 out of 5 stars', 'memzu-membership' ) . '">' . str_repeat( memzu_icon( 'star' ), 5 ) . '</span><blockquote>' . esc_html( $style['side_quote'] ) . '</blockquote>'
				. ( $style['side_author'] ? '<figcaption><span class="mz-side__initials" aria-hidden="true">' . esc_html( self::initials( $style['side_author'] ) ) . '</span>' . esc_html( $style['side_author'] ) . '</figcaption>' : '' ) . '</figure>';
		}
		if ( $style['side_note'] ) {
			$foot .= '<div class="mz-side__note"><span class="mz-side__faces" aria-hidden="true"><i></i><i></i><i></i><i></i></span><span>' . esc_html( $style['side_note'] ) . '</span></div>';
		}
		if ( $foot ) {
			$html .= '<div class="mz-side__foot">' . $foot . '</div>';
		}
		return $html . '</aside>';
	}

	/**
	 * Icon tile and site name at the top of a brand panel or banner.
	 *
	 * @param array $style Style.
	 * @return string Safe HTML.
	 */
	public static function panel_top( $style ) {
		if ( ! $style['side_icon'] && ! $style['side_brand'] ) {
			return '';
		}
		return '<div class="mz-side__top">'
			. ( $style['side_icon'] ? '<span class="mz-side__mark">' . memzu_icon( $style['side_icon'] ) . '</span>' : '' )
			. ( $style['side_brand'] ? '<span class="mz-side__brand">' . esc_html( get_bloginfo( 'name' ) ) . '</span>' : '' )
			. '</div>';
	}

	/**
	 * Parses "value | label" lines.
	 *
	 * @param string $raw Raw text.
	 * @return array[]
	 */
	public static function panel_stats( $raw ) {
		$out = array();
		foreach ( array_filter( array_map( 'trim', explode( "\n", (string) $raw ) ) ) as $line ) {
			$parts = array_map( 'trim', explode( '|', $line, 2 ) );
			$out[] = array( $parts[0], isset( $parts[1] ) ? $parts[1] : '' );
		}
		return array_slice( $out, 0, 3 );
	}

	/**
	 * Initials of a name ("Maya Chen, COO" → "MC").
	 *
	 * @param string $name Name.
	 * @return string
	 */
	private static function initials( $name ) {
		$name  = trim( strtok( $name, ',' ) );
		$words = preg_split( '/\s+/', $name );
		$out   = '';
		foreach ( array_slice( $words, 0, 2 ) as $word ) {
			$out .= function_exists( 'mb_substr' ) ? mb_substr( $word, 0, 1 ) : substr( $word, 0, 1 );
		}
		return strtoupper( $out );
	}

	/**
	 * Hero strip for the banner layout.
	 *
	 * @param array $style Style.
	 * @return string Safe HTML.
	 */
	public static function banner( $style ) {
		if ( 'banner' !== $style['layout'] ) {
			return '';
		}
		$html = '<div class="mz-banner mz-panel-' . esc_attr( $style['panel_style'] ) . '">' . self::panel_top( $style );
		if ( $style['side_badge'] ) {
			$html .= '<span class="mz-side__badge">' . esc_html( $style['side_badge'] ) . '</span>';
		}
		if ( $style['side_title'] ) {
			$html .= '<h3 class="mz-side__title">' . esc_html( $style['side_title'] ) . '</h3>';
		}
		if ( $style['side_text'] ) {
			$html .= '<p class="mz-side__text">' . esc_html( $style['side_text'] ) . '</p>';
		}
		return $html . '</div>';
	}

	/**
	 * Notice shown on the login page after redirects.
	 *
	 * @return string
	 */
	private static function login_notice() {
		$code     = isset( $_GET['memzu_notice'] ) ? sanitize_key( wp_unslash( $_GET['memzu_notice'] ) ) : ''; // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- Display only; allow-listed.
		$notices  = array(
			'verified'         => array( 'success', __( 'Your email is confirmed. You can log in now.', 'memzu-membership' ) ),
			'verified_pending' => array( 'info', __( 'Email confirmed! Your account is now waiting for approval.', 'memzu-membership' ) ),
			'verify_failed'    => array( 'error', __( 'That confirmation link is invalid or expired. Log in to get a new one.', 'memzu-membership' ) ),
			'reset_done'       => array( 'success', __( 'Password changed. Log in with your new password.', 'memzu-membership' ) ),
		);
		/**
		 * A notice from an extension for the login page: array( type, text ) or null.
		 *
		 * @param array|null $notice Notice.
		 */
		$extra = apply_filters( 'memzu_login_page_notice', null );
		if ( is_array( $extra ) && isset( $extra['type'], $extra['text'] ) ) {
			return '<div class="mz-ui mz-notice mz-notice--' . esc_attr( $extra['type'] ) . '" role="status">' . esc_html( $extra['text'] ) . '</div>';
		}
		if ( ! isset( $notices[ $code ] ) ) {
			return '';
		}
		return '<div class="mz-ui mz-notice mz-notice--' . esc_attr( $notices[ $code ][0] ) . '" role="status">' . esc_html( $notices[ $code ][1] ) . '</div>';
	}

	/**
	 * [memzu_register id=""].
	 *
	 * @param array $atts Attributes.
	 * @return string
	 */
	public static function register_shortcode( $atts ) {
		$atts = shortcode_atts(
			array(
				'id'       => 0,
				'redirect' => '',
				'plan'     => '',
			),
			$atts,
			'memzu_register'
		);
		self::enqueue();
		if ( is_user_logged_in() && ! self::is_builder_preview() ) {
			return memzu_template( 'logged-in', array( 'user' => wp_get_current_user() ) );
		}
		if ( ! memzu_get( 'registration.open', true ) ) {
			return '<div class="mz-ui mz-notice mz-notice--info">' . esc_html__( 'Registration is closed at the moment.', 'memzu-membership' ) . '</div>';
		}
		$plan = $atts['plan'] ? $atts['plan'] : ( isset( $_GET['plan'] ) ? sanitize_text_field( wp_unslash( $_GET['plan'] ) ) : '' ); // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- Display only.
		$id   = absint( $atts['id'] ) ? absint( $atts['id'] ) : Memzu_Forms::default_id( 'register' );
		return self::render_form(
			$id,
			array(
				'redirect' => $atts['redirect'],
				'plan'     => $plan,
			)
		);
	}

	/**
	 * Whether the request is the admin builder preview.
	 *
	 * @return bool
	 */
	private static function is_builder_preview() {
		return ! empty( $GLOBALS['memzu_builder_preview'] );
	}

	/**
	 * [memzu_login id=""] – also hosts the lost/reset password screens.
	 *
	 * @param array $atts Attributes.
	 * @return string
	 */
	public static function login_shortcode( $atts = array() ) {
		$atts = shortcode_atts(
			array(
				'id'       => 0,
				'redirect' => '',
			),
			$atts,
			'memzu_login'
		);
		self::enqueue();
		// phpcs:disable WordPress.Security.NonceVerification.Recommended -- Display only.
		$action   = isset( $_GET['memzu_action'] ) ? sanitize_key( wp_unslash( $_GET['memzu_action'] ) ) : '';
		$redirect = $atts['redirect'] ? $atts['redirect'] : ( isset( $_GET['redirect_to'] ) ? esc_url_raw( wp_unslash( $_GET['redirect_to'] ) ) : '' );
		// phpcs:enable
		$notice = self::login_notice();

		if ( 'lost' === $action ) {
			return $notice . memzu_template( 'lost-password', array() );
		}
		if ( 'reset' === $action ) {
			// phpcs:disable WordPress.Security.NonceVerification.Recommended -- Verified by check_password_reset_key().
			$key   = isset( $_GET['key'] ) ? sanitize_text_field( wp_unslash( $_GET['key'] ) ) : '';
			$login = isset( $_GET['login'] ) ? sanitize_user( wp_unslash( $_GET['login'] ) ) : '';
			// phpcs:enable
			$valid = ! is_wp_error( check_password_reset_key( $key, $login ) );
			return memzu_template(
				'reset-password',
				array(
					'key'   => $key,
					'login' => $login,
					'valid' => $valid,
				)
			);
		}
		if ( is_user_logged_in() && ! self::is_builder_preview() ) {
			return memzu_template( 'logged-in', array( 'user' => wp_get_current_user() ) );
		}
		$id = absint( $atts['id'] ) ? absint( $atts['id'] ) : Memzu_Forms::default_id( 'login' );
		return $notice . self::render_form( $id, array( 'redirect' => $redirect ) );
	}

	/**
	 * [memzu_account].
	 *
	 * @return string
	 */
	public static function account_shortcode() {
		self::enqueue();
		return Memzu_Account::render();
	}

	/**
	 * [memzu_checkout].
	 *
	 * @param array $atts Attributes.
	 * @return string
	 */
	public static function checkout_shortcode( $atts ) {
		self::enqueue();
		return Memzu_Checkout::render( (array) $atts );
	}

	/**
	 * [memzu_plans ids="" heading="" columns=""].
	 *
	 * @param array $atts Attributes.
	 * @return string
	 */
	public static function plans_shortcode( $atts = array() ) {
		self::enqueue();
		$atts  = shortcode_atts(
			array(
				'ids'     => '',
				'heading' => '',
				'intro'   => '',
			),
			$atts,
			'memzu_plans'
		);
		$ids   = memzu_int_list( $atts['ids'] );
		$plans = Memzu_Plans::all(
			array(
				'sellable'   => true,
				'status'     => 'active',
				'visibility' => $ids ? 'all' : 'public',
				'ids'        => $ids,
			)
		);
		return memzu_template(
			'plans',
			array(
				'plans'   => $plans,
				'heading' => $atts['heading'],
				'intro'   => $atts['intro'],
				'current' => Memzu_Memberships::active_plan_ids( get_current_user_id() ),
			)
		);
	}

	/**
	 * [memzu_logout text=""].
	 *
	 * @param array $atts Attributes.
	 * @return string
	 */
	public static function logout_shortcode( $atts ) {
		if ( ! is_user_logged_in() ) {
			return '';
		}
		$atts = shortcode_atts( array( 'text' => __( 'Log out', 'memzu-membership' ) ), $atts, 'memzu_logout' );
		return '<a class="mz-logout-link" href="' . esc_url( wp_logout_url( home_url( '/' ) ) ) . '">' . esc_html( $atts['text'] ) . '</a>';
	}

	/**
	 * [memzu_user field="first_name"] – prints a field of the current member.
	 *
	 * @param array $atts Attributes.
	 * @return string
	 */
	public static function user_shortcode( $atts ) {
		$atts = shortcode_atts(
			array(
				'field'    => 'display_name',
				'fallback' => '',
			),
			$atts,
			'memzu_user'
		);
		$user = wp_get_current_user();
		if ( ! $user->exists() ) {
			return esc_html( $atts['fallback'] );
		}
		$field = sanitize_key( $atts['field'] );
		$safe  = array( 'display_name', 'first_name', 'last_name', 'user_login', 'user_email', 'description', 'user_url' );
		if ( in_array( $field, $safe, true ) ) {
			return esc_html( $user->$field );
		}
		if ( 'plan' === $field ) {
			$names = array();
			foreach ( Memzu_Memberships::for_user( $user->ID ) as $m ) {
				if ( $m['has_access'] ) {
					$names[] = $m['plan_name'];
				}
			}
			return esc_html( $names ? implode( ', ', $names ) : $atts['fallback'] );
		}
		$all = Memzu_Fields::profile_fields();
		if ( isset( $all[ $field ] ) ) {
			return esc_html( Memzu_Fields::display( $all[ $field ], get_user_meta( $user->ID, Memzu_Fields::meta_key( $field ), true ) ) );
		}
		return esc_html( $atts['fallback'] );
	}
}
