<?php
/**
 * Shows what Memzu Pro adds, inside Memzu's own screens only.
 *
 * Nothing here is a locked feature: the Pro code is not part of the free
 * plugin. These are descriptions, screenshots and links to the upgrade page.
 *
 * @package Memzu
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Upsell.
 */
class Memzu_Upsell {

	const META_DISMISSED = 'memzu_upsell_dismissed';
	const META_TIPS      = 'memzu_upsell_tips_hidden';

	/**
	 * Hooks (admin only, and only while Pro is not running).
	 */
	public static function init() {
		if ( class_exists( 'Memzu_Pro', false ) ) {
			return;
		}
		add_action( 'memzu_admin_enqueued', array( __CLASS__, 'assets' ) );
		add_filter( 'memzu_admin_data', array( __CLASS__, 'data' ) );
		add_action( 'memzu_rest_routes', array( __CLASS__, 'routes' ) );
	}

	/**
	 * Route that hides the dashboard card or the settings tips for the current user.
	 */
	public static function routes() {
		register_rest_route(
			Memzu_Rest::NS,
			'/upsell/dismiss',
			array(
				'methods'             => 'POST',
				'permission_callback' => array( 'Memzu_Rest', 'can' ),
				'args'                => array(
					'what' => array(
						'type'    => 'string',
						'enum'    => array( 'promo', 'tips' ),
						'default' => 'promo',
					),
				),
				'callback'            => static function ( WP_REST_Request $request ) {
					update_user_meta( get_current_user_id(), 'tips' === $request['what'] ? self::META_TIPS : self::META_DISMISSED, '1' );
					return array( 'hidden' => $request['what'] );
				},
			)
		);
	}

	/**
	 * The overview script loads before the admin app and the builder, which read its filters.
	 *
	 * @param string $screen app|builder.
	 */
	public static function assets( $screen ) {
		$before = 'builder' === $screen ? 'memzu-builder' : 'memzu-admin-app';
		$after  = 'builder' === $screen ? 'memzu-templates' : 'memzu-admin-sitepages';
		wp_enqueue_style( 'memzu-upsell', MEMZU_URL . 'resources/css/upsell.css', array( 'memzu-admin' ), MEMZU_VERSION );
		wp_register_script( 'memzu-upsell', MEMZU_URL . 'resources/js/upsell.js', array( $after ), MEMZU_VERSION, true );
		wp_set_script_translations( 'memzu-upsell', 'memzu-membership' );
		$scripts = wp_scripts();
		if ( isset( $scripts->registered[ $before ] ) && ! in_array( 'memzu-upsell', $scripts->registered[ $before ]->deps, true ) ) {
			$scripts->registered[ $before ]->deps[] = 'memzu-upsell';
		}
		wp_enqueue_script( 'memzu-upsell' );
	}

	/**
	 * Upgrade links, the Pro template screenshots and the demo video IDs.
	 *
	 * @param array $data Admin data.
	 * @return array
	 */
	public static function data( $data ) {
		$fs = function_exists( 'memzu_fs' ) ? memzu_fs() : null;

		$templates = array();
		foreach ( self::templates() as $id => $t ) {
			$templates[] = array(
				'id'          => $id,
				'name'        => $t[0],
				'industry'    => $t[1],
				'description' => $t[2],
				'image'       => MEMZU_URL . 'resources/images/pro-templates/' . $id . '.jpg',
			);
		}

		$data['upsell'] = array(
			'upgradeUrl' => $fs ? $fs->get_upgrade_url() : admin_url( 'admin.php?page=memzu-pricing' ),
			'trialUrl'   => $fs ? $fs->get_trial_url() : admin_url( 'admin.php?page=memzu-pricing&trial=true' ),
			'trialDays'  => 7,
			'dismissed'  => (bool) get_user_meta( get_current_user_id(), self::META_DISMISSED, true ),
			'tipsHidden' => (bool) get_user_meta( get_current_user_id(), self::META_TIPS, true ),
			'templates'  => $templates,
			// YouTube demo videos. Nothing loads from YouTube until the admin clicks "Watch".
			'videos'     => self::videos(),
		);
		return $data;
	}

	/**
	 * YouTube video IDs of the Pro demos. An empty ID hides that "Watch" button.
	 *
	 * @return array
	 */
	private static function videos() {
		$ids = array(
			'payments'  => '',
			'login'     => '',
			'forms'     => '',
			'templates' => '',
			'community' => '',
			'insights'  => '',
		);
		$out = array();
		foreach ( $ids as $key => $id ) {
			if ( preg_match( '/^[A-Za-z0-9_-]{11}$/', $id ) ) {
				$out[ $key ] = $id;
			}
		}
		return $out;
	}

	/**
	 * Pro template sets shown as screenshots: id => [ name, industry, description ].
	 *
	 * @return array
	 */
	private static function templates() {
		return array(
			'academy'   => array( __( 'Academy', 'memzu-membership' ), __( 'Online courses', 'memzu-membership' ), __( 'Student sign-up with goals and level, a learning panel and a progress promise.', 'memzu-membership' ) ),
			'fitness'   => array( __( 'Studio', 'memzu-membership' ), __( 'Fitness & wellness', 'memzu-membership' ), __( 'Energetic split layout for gyms, yoga studios and coaches.', 'memzu-membership' ) ),
			'clinic'    => array( __( 'Care', 'memzu-membership' ), __( 'Clinics & health', 'memzu-membership' ), __( 'A calm, light patient portal with date of birth and contact details.', 'memzu-membership' ) ),
			'estate'    => array( __( 'Estate', 'memzu-membership' ), __( 'Real estate', 'memzu-membership' ), __( 'Buyers and sellers sign up for new listings, with a testimonial panel.', 'memzu-membership' ) ),
			'boutique'  => array( __( 'Boutique', 'memzu-membership' ), __( 'Online store', 'memzu-membership' ), __( 'A fashion banner with style picks for shop members.', 'memzu-membership' ) ),
			'cause'     => array( __( 'Cause', 'memzu-membership' ), __( 'Nonprofit & community', 'memzu-membership' ), __( 'Warm volunteer and supporter sign-up with an impact panel.', 'memzu-membership' ) ),
			'editorial' => array( __( 'Editorial', 'memzu-membership' ), __( 'News & media', 'memzu-membership' ), __( 'A paper-like reader sign-up for newsletters and paid articles.', 'memzu-membership' ) ),
			'creator'   => array( __( 'Creator', 'memzu-membership' ), __( 'Creators & coaches', 'memzu-membership' ), __( 'Fan membership with a personal welcome and member perks.', 'memzu-membership' ) ),
			'summit'    => array( __( 'Summit', 'memzu-membership' ), __( 'Events', 'memzu-membership' ), __( 'Full-page dark event design with a ticket picker.', 'memzu-membership' ) ),
			'advisor'   => array( __( 'Advisor', 'memzu-membership' ), __( 'Finance & consulting', 'memzu-membership' ), __( 'A secure client portal with a math check and no social login.', 'memzu-membership' ) ),
			'talent'    => array( __( 'Talent', 'memzu-membership' ), __( 'Jobs & careers', 'memzu-membership' ), __( 'Candidate sign-up with role, experience and a CV upload.', 'memzu-membership' ) ),
		);
	}
}
