<?php
/**
 * Admin menu, the admin app shell and small wp-admin integrations.
 *
 * @package Memzu
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Admin.
 */
class Memzu_Admin {

	/**
	 * App routes shown in the WP submenu.
	 *
	 * @return array route => label
	 */
	public static function routes() {
		return array(
			''         => __( 'Dashboard', 'memzu-membership' ),
			'members'  => __( 'Members', 'memzu-membership' ),
			'plans'    => __( 'Memberships', 'memzu-membership' ),
			'forms'    => __( 'Forms & Pages', 'memzu-membership' ),
			'settings' => __( 'Settings', 'memzu-membership' ),
		);
	}

	/**
	 * Hooks.
	 */
	public static function init() {
		add_action( 'admin_menu', array( __CLASS__, 'menu' ) );
		// Hide the builder entry only after WordPress has resolved and authorised the page.
		add_action( 'admin_head', array( __CLASS__, 'menu_cleanup' ) );
		add_action( 'admin_enqueue_scripts', array( __CLASS__, 'assets' ) );
		add_action( 'admin_init', array( __CLASS__, 'activation_redirect' ) );
		add_filter( 'admin_body_class', array( __CLASS__, 'body_class' ) );
		add_filter( 'plugin_action_links_' . plugin_basename( MEMZU_FILE ), array( __CLASS__, 'action_links' ) );
		add_filter( 'manage_users_columns', array( __CLASS__, 'user_column' ) );
		add_filter( 'manage_users_custom_column', array( __CLASS__, 'user_column_value' ), 10, 3 );
		add_action( 'wp_nav_menu_item_custom_fields', array( __CLASS__, 'menu_item_field' ), 10, 2 );
		add_action( 'wp_update_nav_menu_item', array( __CLASS__, 'menu_item_save' ), 10, 2 );
		add_filter( 'display_post_states', array( __CLASS__, 'post_states' ), 10, 2 );
	}

	/**
	 * Menu.
	 */
	public static function menu() {
		global $submenu;
		$icon = 'data:image/svg+xml;base64,' . base64_encode( '<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="#a7aaad" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><circle cx="9" cy="8" r="3.5"/><path d="M2.5 20a6.5 6.5 0 0 1 13 0"/><path d="m16 11 2 2 4-4"/></svg>' ); // phpcs:ignore WordPress.PHP.DiscouragedPHPFunctions.obfuscation_base64_encode -- Menu icon data URI.

		add_menu_page( __( 'Memzu', 'memzu-membership' ), __( 'Memzu', 'memzu-membership' ), MEMZU_CAP, 'memzu', array( __CLASS__, 'render' ), $icon, 58 );
		add_submenu_page( 'memzu', __( 'Form builder', 'memzu-membership' ), __( 'Form builder', 'memzu-membership' ), MEMZU_CAP, 'memzu-builder', array( __CLASS__, 'render_builder' ) );

		if ( ! current_user_can( MEMZU_CAP ) ) {
			return;
		}
		$count = self::queue_count();
		// phpcs:disable WordPress.WP.GlobalVariablesOverride.Prohibited -- Adding hash routes of our own single-page app to our own submenu.
		$submenu['memzu'] = array();
		foreach ( self::routes() as $route => $label ) {
			$text = $label;
			if ( 'members' === $route && $count ) {
				$text .= ' <span class="awaiting-mod count-' . absint( $count ) . '"><span class="pending-count">' . number_format_i18n( $count ) . '</span></span>';
			}
			$submenu['memzu'][] = array( $text, MEMZU_CAP, 'admin.php?page=memzu#/' . $route, $label );
		}
		$submenu['memzu'][] = array( __( 'Form builder', 'memzu-membership' ), MEMZU_CAP, 'memzu-builder', __( 'Form builder', 'memzu-membership' ) );
		// phpcs:enable
	}

	/**
	 * Hides the builder entry (it opens from the Forms screen).
	 */
	public static function menu_cleanup() {
		global $submenu;
		if ( empty( $submenu['memzu'] ) ) {
			return;
		}
		foreach ( $submenu['memzu'] as $i => $item ) {
			if ( 'memzu-builder' === $item[2] ) {
				unset( $submenu['memzu'][ $i ] ); // phpcs:ignore WordPress.WP.GlobalVariablesOverride.Prohibited -- Hiding our own page from the menu.
			}
		}
	}

	/**
	 * Items waiting in the Action Center.
	 *
	 * @return int
	 */
	public static function queue_count() {
		$cached = get_transient( 'memzu_queue_count' );
		if ( false !== $cached ) {
			return (int) $cached;
		}
		$pending = new WP_User_Query(
			array(
				'meta_key'    => Memzu_Users::STATUS_META, // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_meta_key -- Cached count.
				'meta_value'  => 'pending', // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_meta_value -- Cached count.
				'count_total' => true,
				'number'      => 1,
				'fields'      => 'ID',
			)
		);
		/**
		 * Number of things waiting for the admin (shown on the menu).
		 *
		 * @param int $count Accounts waiting for approval.
		 */
		$count = (int) apply_filters( 'memzu_queue_count', (int) $pending->get_total() );
		set_transient( 'memzu_queue_count', $count, 5 * MINUTE_IN_SECONDS );
		return $count;
	}

	/**
	 * Whether the current screen is ours.
	 *
	 * @param string $hook Hook suffix.
	 * @return string app|builder|''
	 */
	private static function screen( $hook ) {
		if ( 'toplevel_page_memzu' === $hook ) {
			return 'app';
		}
		if ( false !== strpos( (string) $hook, 'memzu-builder' ) ) {
			return 'builder';
		}
		return '';
	}

	/**
	 * Body classes.
	 *
	 * @param string $classes Classes.
	 * @return string
	 */
	public static function body_class( $classes ) {
		$screen = get_current_screen();
		if ( $screen && self::screen( $screen->id ) ) {
			$classes .= ' memzu-screen memzu-screen-' . self::screen( $screen->id );
		}
		return $classes;
	}

	/**
	 * Assets for our screens only.
	 *
	 * @param string $hook Hook suffix.
	 */
	public static function assets( $hook ) {
		if ( in_array( $hook, array( 'post.php', 'post-new.php', 'nav-menus.php' ), true ) ) {
			wp_enqueue_style( 'memzu-metabox', MEMZU_URL . 'resources/css/metabox.css', array(), MEMZU_VERSION );
			return;
		}
		$screen = self::screen( $hook );
		if ( ! $screen ) {
			return;
		}

		wp_enqueue_media();
		wp_enqueue_script( 'memzu-motion', MEMZU_URL . 'resources/vendor/motion/motion.js', array(), '11.18.2', true );
		wp_enqueue_style( 'memzu-front', MEMZU_URL . 'resources/css/front.css', array(), MEMZU_VERSION );
		wp_add_inline_style( 'memzu-front', memzu_brand_css() );
		wp_enqueue_style( 'memzu-admin', MEMZU_URL . 'resources/css/admin.css', array( 'memzu-front' ), MEMZU_VERSION );
		wp_enqueue_script( 'memzu-admin-core', MEMZU_URL . 'resources/js/admin-core.js', array( 'memzu-motion', 'wp-i18n' ), MEMZU_VERSION, true );
		wp_enqueue_script( 'memzu-form-render', MEMZU_URL . 'resources/js/form-render.js', array( 'memzu-admin-core' ), MEMZU_VERSION, true );
		wp_enqueue_script( 'memzu-templates', MEMZU_URL . 'resources/js/admin-templates.js', array( 'memzu-form-render' ), MEMZU_VERSION, true );
		wp_set_script_translations( 'memzu-templates', 'memzu-membership' );

		if ( 'builder' === $screen ) {
			wp_enqueue_script( 'memzu-builder', MEMZU_URL . 'resources/js/admin-builder.js', array( 'memzu-templates' ), MEMZU_VERSION, true );
			wp_set_script_translations( 'memzu-builder', 'memzu-membership' );
		} else {
			wp_enqueue_script( 'memzu-admin-pages', MEMZU_URL . 'resources/js/admin-pages.js', array( 'memzu-templates' ), MEMZU_VERSION, true );
			wp_enqueue_script( 'memzu-admin-pages2', MEMZU_URL . 'resources/js/admin-pages-2.js', array( 'memzu-admin-pages' ), MEMZU_VERSION, true );
			wp_enqueue_script( 'memzu-admin-sitepages', MEMZU_URL . 'resources/js/admin-sitepages.js', array( 'memzu-admin-pages2' ), MEMZU_VERSION, true );
			wp_enqueue_script( 'memzu-admin-app', MEMZU_URL . 'resources/js/admin-app.js', array( 'memzu-admin-sitepages' ), MEMZU_VERSION, true );
			wp_set_script_translations( 'memzu-admin-sitepages', 'memzu-membership' );
			wp_set_script_translations( 'memzu-admin-pages', 'memzu-membership' );
			wp_set_script_translations( 'memzu-admin-pages2', 'memzu-membership' );
			wp_set_script_translations( 'memzu-admin-app', 'memzu-membership' );
		}
		wp_set_script_translations( 'memzu-admin-core', 'memzu-membership' );
		wp_set_script_translations( 'memzu-form-render', 'memzu-membership' );

		$user = wp_get_current_user();
		$plans = array();
		foreach ( Memzu_Plans::all() as $plan ) {
			$plans[] = array(
				'id'    => $plan['id'],
				'name'  => $plan['name'],
				'color' => $plan['color'],
				'price' => $plan['price_label'],
				'type'  => $plan['type'],
				'badge' => $plan['badge'],
			);
		}
		$types = array();
		foreach ( Memzu_Fields::types() as $key => $type ) {
			$types[ $key ] = $type;
		}

		wp_localize_script(
			'memzu-admin-core',
			'MEMZU_ADMIN',
			/**
			 * Data for the admin app; add-ons add their own keys.
			 *
			 * @param array  $data   Data.
			 * @param string $screen app|builder.
			 */
			apply_filters(
				'memzu_admin_data',
				array(
				'screen'     => $screen,
				'rest'       => esc_url_raw( rest_url( Memzu_Rest::NS ) ),
				'nonce'      => wp_create_nonce( 'wp_rest' ),
				'adminUrl'   => admin_url(),
				'appUrl'     => admin_url( 'admin.php?page=memzu' ),
				'builderUrl' => admin_url( 'admin.php?page=memzu-builder' ),
				'siteUrl'    => home_url( '/' ),
				'siteName'   => get_bloginfo( 'name' ),
				'formId'     => isset( $_GET['form'] ) ? absint( $_GET['form'] ) : 0, // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- Read-only navigation.
				'user'       => array(
					'name'   => $user->first_name ? $user->first_name : $user->display_name,
					'avatar' => get_avatar_url( $user->ID, array( 'size' => 64 ) ),
				),
				'plans'      => $plans,
				'roles'      => Memzu_Rest::roles(),
				'fieldTypes' => $types,
				'currency'   => memzu_get( 'payments.currency', 'USD' ),
				'offlineGateways' => Memzu_Payments::offline_gateways(),
				'symbol'     => memzu_currencies()[ memzu_get( 'payments.currency', 'USD' ) ]['symbol'],
				'brand'      => memzu_get( 'general.brand_color', '#4f46e5' ),
				'motion'     => (bool) memzu_get( 'general.motion', true ),
				'strength'   => (int) memzu_get( 'registration.min_strength', 2 ),
				'version'    => MEMZU_VERSION,
				'pages'      => array_map(
					static function ( $id ) {
						return $id ? get_permalink( $id ) : '';
					},
					(array) memzu_get( 'general.pages', array() )
				),
				),
				$screen
			)
		);

		/**
		 * Admin assets are enqueued (add-ons enqueue theirs here).
		 *
		 * @param string $screen app|builder.
		 */
		do_action( 'memzu_admin_enqueued', $screen );
	}

	/**
	 * App mount.
	 */
	public static function render() {
		echo '<div id="memzu-app" class="mz-admin" data-screen="app"><div class="mza-boot"><span class="mza-boot__logo"></span></div></div>';
		echo '<noscript><p>' . esc_html__( 'Memzu needs JavaScript enabled.', 'memzu-membership' ) . '</p></noscript>';
	}

	/**
	 * Builder mount.
	 */
	public static function render_builder() {
		echo '<div id="memzu-app" class="mz-admin mz-admin--builder" data-screen="builder"><div class="mza-boot"><span class="mza-boot__logo"></span></div></div>';
		echo '<noscript><p>' . esc_html__( 'Memzu needs JavaScript enabled.', 'memzu-membership' ) . '</p></noscript>';
	}

	/**
	 * Opens the app once after a single activation.
	 */
	public static function activation_redirect() {
		if ( ! get_transient( 'memzu_activation_redirect' ) ) {
			return;
		}
		delete_transient( 'memzu_activation_redirect' );
		if ( wp_doing_ajax() || is_network_admin() || ! current_user_can( MEMZU_CAP ) ) {
			return;
		}
		wp_safe_redirect( admin_url( 'admin.php?page=memzu#/welcome' ) );
		exit;
	}

	/**
	 * Plugins list links.
	 *
	 * @param array $links Links.
	 * @return array
	 */
	public static function action_links( $links ) {
		array_unshift( $links, '<a href="' . esc_url( admin_url( 'admin.php?page=memzu#/settings' ) ) . '">' . esc_html__( 'Settings', 'memzu-membership' ) . '</a>' );
		return $links;
	}

	/**
	 * Users table column.
	 *
	 * @param array $columns Columns.
	 * @return array
	 */
	public static function user_column( $columns ) {
		$columns['memzu'] = __( 'Membership', 'memzu-membership' );
		return $columns;
	}

	/**
	 * Users table column value.
	 *
	 * @param string $output  Output.
	 * @param string $column  Column.
	 * @param int    $user_id User.
	 * @return string
	 */
	public static function user_column_value( $output, $column, $user_id ) {
		if ( 'memzu' !== $column ) {
			return $output;
		}
		$status = Memzu_Users::status( $user_id );
		$plans  = array();
		foreach ( Memzu_Memberships::for_user( $user_id ) as $m ) {
			if ( $m['has_access'] ) {
				$plans[] = esc_html( $m['plan_name'] );
			}
		}
		$out = $plans ? implode( ', ', $plans ) : '—';
		if ( 'approved' !== $status ) {
			$out .= '<br><em>' . esc_html( Memzu_Users::status_label( $status ) ) . '</em>';
		}
		return '<a href="' . esc_url( admin_url( 'admin.php?page=memzu#/members/' . absint( $user_id ) ) ) . '">' . $out . '</a>';
	}

	/**
	 * Marks plugin pages in the Pages list.
	 *
	 * @param array   $states States.
	 * @param WP_Post $post   Post.
	 * @return array
	 */
	public static function post_states( $states, $post ) {
		$pages = array_map( 'absint', (array) memzu_get( 'general.pages', array() ) );
		$key   = array_search( (int) $post->ID, $pages, true );
		if ( false !== $key ) {
			/* translators: %s: page purpose */
			$states['memzu'] = sprintf( __( 'Memzu %s', 'memzu-membership' ), ucfirst( (string) $key ) );
		}
		return $states;
	}

	/**
	 * Visibility control on each menu item.
	 *
	 * @param int     $item_id Item.
	 * @param WP_Post $item    Item.
	 */
	public static function menu_item_field( $item_id, $item ) {
		$rule  = get_post_meta( $item_id, '_memzu_menu', true );
		$rule  = is_array( $rule ) ? $rule : array( 'mode' => 'everyone', 'plans' => array() );
		$plans = Memzu_Plans::all( array( 'status' => 'active' ) );
		?>
		<div class="memzu-menu-field description description-wide">
			<label for="memzu-menu-<?php echo absint( $item_id ); ?>"><?php esc_html_e( 'Who sees this item (Memzu)', 'memzu-membership' ); ?></label>
			<select id="memzu-menu-<?php echo absint( $item_id ); ?>" name="memzu_menu[<?php echo absint( $item_id ); ?>][mode]">
				<option value="everyone" <?php selected( $rule['mode'], 'everyone' ); ?>><?php esc_html_e( 'Everyone', 'memzu-membership' ); ?></option>
				<option value="logged_in" <?php selected( $rule['mode'], 'logged_in' ); ?>><?php esc_html_e( 'Logged-in members', 'memzu-membership' ); ?></option>
				<option value="guests" <?php selected( $rule['mode'], 'guests' ); ?>><?php esc_html_e( 'Logged-out visitors', 'memzu-membership' ); ?></option>
				<option value="plans" <?php selected( $rule['mode'], 'plans' ); ?>><?php esc_html_e( 'Members of plans…', 'memzu-membership' ); ?></option>
			</select>
			<?php if ( $plans ) : ?>
				<span class="memzu-menu-plans">
					<?php foreach ( $plans as $plan ) : ?>
						<label><input type="checkbox" name="memzu_menu[<?php echo absint( $item_id ); ?>][plans][]" value="<?php echo absint( $plan['id'] ); ?>" <?php checked( in_array( $plan['id'], array_map( 'absint', (array) $rule['plans'] ), true ) ); ?>> <?php echo esc_html( $plan['name'] ); ?></label>
					<?php endforeach; ?>
				</span>
			<?php endif; ?>
		</div>
		<?php
	}

	/**
	 * Saves the menu item visibility.
	 *
	 * @param int $menu_id Menu.
	 * @param int $item_id Item.
	 */
	public static function menu_item_save( $menu_id, $item_id ) {
		if ( ! current_user_can( 'edit_theme_options' ) || ! isset( $_POST['update-nav-menu-nonce'] ) || ! wp_verify_nonce( sanitize_text_field( wp_unslash( $_POST['update-nav-menu-nonce'] ) ), 'update-nav_menu' ) ) {
			return;
		}
		if ( ! isset( $_POST['memzu_menu'][ $item_id ] ) || ! is_array( $_POST['memzu_menu'][ $item_id ] ) ) {
			return;
		}
		$raw  = memzu_clean_input( wp_unslash( $_POST['memzu_menu'][ $item_id ] ) ); // phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized -- memzu_clean_input() sanitizes every value.
		$mode = isset( $raw['mode'] ) && in_array( $raw['mode'], array( 'everyone', 'logged_in', 'guests', 'plans' ), true ) ? $raw['mode'] : 'everyone';
		if ( 'everyone' === $mode ) {
			delete_post_meta( $item_id, '_memzu_menu' );
			return;
		}
		update_post_meta(
			$item_id,
			'_memzu_menu',
			array(
				'mode'  => $mode,
				'plans' => isset( $raw['plans'] ) ? memzu_int_list( $raw['plans'] ) : array(),
			)
		);
	}
}
