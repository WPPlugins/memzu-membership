<?php
/**
 * Activation, database tables, default pages and forms.
 *
 * @package Memzu
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Installer.
 */
class Memzu_Install {

	/**
	 * Activation hook.
	 *
	 * @param bool $network_wide Network activation.
	 */
	public static function activate( $network_wide = false ) {
		self::install();

		// Open the setup screen once, only for a single, non-network activation.
		if ( ! $network_wide && ! isset( $_GET['activate-multi'] ) ) { // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- Core activation request; read only.
			set_transient( 'memzu_activation_redirect', 1, 60 );
		}
	}

	/**
	 * Deactivation hook.
	 */
	public static function deactivate() {
		wp_clear_scheduled_hook( 'memzu_hourly' );
		wp_clear_scheduled_hook( 'memzu_daily' );
		flush_rewrite_rules();
	}

	/**
	 * Runs the installer again when the stored DB version is older.
	 */
	public static function maybe_upgrade() {
		if ( get_option( 'memzu_db_version' ) !== MEMZU_DB_VERSION ) {
			self::install();
		}
	}

	/**
	 * Full install routine (safe to run repeatedly).
	 */
	public static function install() {
		self::create_tables();
		self::add_caps();

		if ( false === get_option( 'memzu_settings', false ) ) {
			add_option( 'memzu_settings', Memzu_Settings::defaults(), '', false );
		}

		Memzu_Forms::register_post_type();
		self::create_default_forms();
		self::create_pages();
		self::create_default_plan();

		if ( ! wp_next_scheduled( 'memzu_hourly' ) ) {
			wp_schedule_event( time() + 300, 'hourly', 'memzu_hourly' );
		}
		if ( ! wp_next_scheduled( 'memzu_daily' ) ) {
			wp_schedule_event( time() + 600, 'daily', 'memzu_daily' );
		}

		update_option( 'memzu_db_version', MEMZU_DB_VERSION, false );
		update_option( 'memzu_flush_rewrites', 1, false );
	}

	/**
	 * Creates or updates the custom tables.
	 */
	private static function create_tables() {
		global $wpdb;
		if ( ! function_exists( 'dbDelta' ) ) {
			require_once ABSPATH . 'wp-admin/includes/upgrade.php';
		}

		$charset = $wpdb->get_charset_collate();
		$plans   = memzu_table( 'plans' );
		$members = memzu_table( 'memberships' );
		$pays    = memzu_table( 'payments' );
		$log     = memzu_table( 'activity' );

		dbDelta(
			"CREATE TABLE {$plans} (
			id bigint(20) unsigned NOT NULL AUTO_INCREMENT,
			name varchar(190) NOT NULL DEFAULT '',
			slug varchar(190) NOT NULL DEFAULT '',
			description text NULL,
			type varchar(20) NOT NULL DEFAULT 'free',
			price decimal(12,2) NOT NULL DEFAULT 0.00,
			duration smallint(5) unsigned NOT NULL DEFAULT 0,
			duration_unit varchar(10) NOT NULL DEFAULT 'day',
			role varchar(60) NOT NULL DEFAULT '',
			features longtext NULL,
			color varchar(20) NOT NULL DEFAULT '',
			featured tinyint(1) NOT NULL DEFAULT 0,
			visibility varchar(20) NOT NULL DEFAULT 'public',
			status varchar(20) NOT NULL DEFAULT 'active',
			redirect_url varchar(255) NOT NULL DEFAULT '',
			sort_order int(11) NOT NULL DEFAULT 0,
			created_at datetime NOT NULL DEFAULT '0000-00-00 00:00:00',
			PRIMARY KEY  (id),
			KEY slug (slug),
			KEY status (status)
			) {$charset};

			CREATE TABLE {$members} (
			id bigint(20) unsigned NOT NULL AUTO_INCREMENT,
			user_id bigint(20) unsigned NOT NULL DEFAULT 0,
			plan_id bigint(20) unsigned NOT NULL DEFAULT 0,
			status varchar(20) NOT NULL DEFAULT 'pending',
			started_at datetime NULL,
			expires_at datetime NULL,
			cancelled_at datetime NULL,
			gateway varchar(30) NOT NULL DEFAULT '',
			gateway_subscription_id varchar(190) NOT NULL DEFAULT '',
			reminded tinyint(1) NOT NULL DEFAULT 0,
			created_at datetime NOT NULL DEFAULT '0000-00-00 00:00:00',
			updated_at datetime NOT NULL DEFAULT '0000-00-00 00:00:00',
			PRIMARY KEY  (id),
			KEY user_id (user_id),
			KEY plan_id (plan_id),
			KEY status (status),
			KEY expires_at (expires_at)
			) {$charset};

			CREATE TABLE {$pays} (
			id bigint(20) unsigned NOT NULL AUTO_INCREMENT,
			user_id bigint(20) unsigned NOT NULL DEFAULT 0,
			plan_id bigint(20) unsigned NOT NULL DEFAULT 0,
			membership_id bigint(20) unsigned NOT NULL DEFAULT 0,
			amount decimal(12,2) NOT NULL DEFAULT 0.00,
			subtotal decimal(12,2) NOT NULL DEFAULT 0.00,
			currency varchar(10) NOT NULL DEFAULT 'USD',
			status varchar(20) NOT NULL DEFAULT 'pending',
			gateway varchar(30) NOT NULL DEFAULT '',
			gateway_txn_id varchar(190) NOT NULL DEFAULT '',
			invoice_number varchar(60) NOT NULL DEFAULT '',
			kind varchar(20) NOT NULL DEFAULT 'initial',
			meta longtext NULL,
			created_at datetime NOT NULL DEFAULT '0000-00-00 00:00:00',
			paid_at datetime NULL,
			PRIMARY KEY  (id),
			KEY user_id (user_id),
			KEY status (status),
			KEY gateway_txn_id (gateway_txn_id),
			KEY created_at (created_at)
			) {$charset};

			CREATE TABLE {$log} (
			id bigint(20) unsigned NOT NULL AUTO_INCREMENT,
			user_id bigint(20) unsigned NOT NULL DEFAULT 0,
			actor_id bigint(20) unsigned NOT NULL DEFAULT 0,
			type varchar(40) NOT NULL DEFAULT '',
			message text NULL,
			meta longtext NULL,
			created_at datetime NOT NULL DEFAULT '0000-00-00 00:00:00',
			PRIMARY KEY  (id),
			KEY user_id (user_id),
			KEY type (type),
			KEY created_at (created_at)
			) {$charset};"
		);
	}

	/**
	 * Grants the management capability to administrators.
	 */
	private static function add_caps() {
		$admin = get_role( 'administrator' );
		if ( $admin && ! $admin->has_cap( MEMZU_CAP ) ) {
			$admin->add_cap( MEMZU_CAP );
		}
	}

	/**
	 * Creates the default registration and login forms once.
	 */
	private static function create_default_forms() {
		$ids = get_option( 'memzu_default_forms', array() );
		$ids = is_array( $ids ) ? $ids : array();

		foreach ( array( 'register', 'login' ) as $type ) {
			if ( ! empty( $ids[ $type ] ) && get_post( $ids[ $type ] ) ) {
				continue;
			}
			$ids[ $type ] = Memzu_Forms::create(
				'register' === $type ? __( 'Registration form', 'memzu-membership' ) : __( 'Login form', 'memzu-membership' ),
				Memzu_Forms::starter( $type )
			);
		}

		update_option( 'memzu_default_forms', $ids, false );
	}

	/**
	 * Creates the front-end pages that do not exist yet.
	 */
	public static function create_pages() {
		$settings = get_option( 'memzu_settings', array() );
		$settings = is_array( $settings ) ? $settings : array();
		$pages    = isset( $settings['general']['pages'] ) && is_array( $settings['general']['pages'] ) ? $settings['general']['pages'] : array();
		$forms    = get_option( 'memzu_default_forms', array() );

		$wanted = array(
			'login'    => array( __( 'Log in', 'memzu-membership' ), '[memzu_login]' ),
			'register' => array( __( 'Create account', 'memzu-membership' ), '[memzu_register id="' . absint( isset( $forms['register'] ) ? $forms['register'] : 0 ) . '"]' ),
			'account'  => array( __( 'My account', 'memzu-membership' ), '[memzu_account]' ),
			'plans'    => array( __( 'Membership plans', 'memzu-membership' ), '[memzu_plans]' ),
			'checkout' => array( __( 'Checkout', 'memzu-membership' ), '[memzu_checkout]' ),
		);

		foreach ( $wanted as $key => $page ) {
			if ( ! empty( $pages[ $key ] ) && 'trash' !== get_post_status( $pages[ $key ] ) && get_post( $pages[ $key ] ) ) {
				continue;
			}
			$id = wp_insert_post(
				array(
					'post_title'     => $page[0],
					'post_content'   => '<!-- wp:shortcode -->' . $page[1] . '<!-- /wp:shortcode -->',
					'post_status'    => 'publish',
					'post_type'      => 'page',
					'comment_status' => 'closed',
				)
			);
			if ( $id && ! is_wp_error( $id ) ) {
				$pages[ $key ] = $id;
			}
		}

		$settings['general']          = isset( $settings['general'] ) && is_array( $settings['general'] ) ? $settings['general'] : array();
		$settings['general']['pages'] = $pages;
		update_option( 'memzu_settings', $settings, false );
		Memzu_Settings::flush();
	}

	/**
	 * Adds one free plan so the pricing page is never empty.
	 */
	private static function create_default_plan() {
		global $wpdb;
		$table = memzu_table( 'plans' );
		// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching, WordPress.DB.PreparedSQL.InterpolatedNotPrepared -- Table name is internal.
		$count = (int) $wpdb->get_var( $wpdb->prepare( "SELECT COUNT(*) FROM %i", $table ) );
		if ( $count > 0 || get_option( 'memzu_seeded_plans' ) ) {
			return;
		}
		Memzu_Plans::save(
			array(
				'name'        => __( 'Community', 'memzu-membership' ),
				'description' => __( 'Free access to the member area and community.', 'memzu-membership' ),
				'type'        => 'free',
				'features'    => array( __( 'Member profile', 'memzu-membership' ), __( 'Members-only posts', 'memzu-membership' ), __( 'Member account page', 'memzu-membership' ) ),
				'color'       => '#0ea5e9',
			)
		);
		Memzu_Plans::save(
			array(
				'name'             => __( 'Premium', 'memzu-membership' ),
				'description'      => __( 'Everything in Community plus premium content, for one year.', 'memzu-membership' ),
				'type'             => 'one_time',
				'price'            => 49,
				'duration'         => 1,
				'duration_unit'    => 'year',
				'featured'         => 1,
				'features'         => array( __( 'Everything in Community', 'memzu-membership' ), __( 'Premium articles', 'memzu-membership' ), __( 'Priority support', 'memzu-membership' ) ),
				'color'            => '#4f46e5',
			)
		);
		update_option( 'memzu_seeded_plans', 1, false );
	}
}
