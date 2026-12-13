<?php

/**
 * Plugin Name:       Memzu – Membership, User Registration & Login
 * Description:       Registration and login form builder with ready-made designs, member accounts, free and paid memberships with PayPal, and content restriction.
 * Version:           1.0.0
 * Requires at least: 6.2
 * Requires PHP:      7.4
 * Author:            Plugsbe
 * Author URI:        https://plugsbe.com/
 * License:           GPLv2 or later
 * License URI:       https://www.gnu.org/licenses/gpl-2.0.html
 * Text Domain:       memzu-membership
 * Domain Path:       /languages
 *
 * @package Memzu
 */
if ( !defined( 'ABSPATH' ) ) {
    exit;
}
// Free and Pro can both be installed; the one activated last takes over.
if ( function_exists( 'memzu_fs' ) ) {
    memzu_fs()->set_basename( false, __FILE__ );
} else {
    define( 'MEMZU_VERSION', '1.0.0' );
    define( 'MEMZU_DB_VERSION', '1.0.0' );
    define( 'MEMZU_FILE', __FILE__ );
    define( 'MEMZU_PATH', plugin_dir_path( __FILE__ ) );
    define( 'MEMZU_URL', plugin_dir_url( __FILE__ ) );
    define( 'MEMZU_CAP', 'memzu_manage' );
    require_once MEMZU_PATH . 'includes/functions.php';
    require_once MEMZU_PATH . 'includes/class-memzu-install.php';
    require_once MEMZU_PATH . 'includes/class-memzu-settings.php';
    require_once MEMZU_PATH . 'includes/class-memzu-activity.php';
    require_once MEMZU_PATH . 'includes/class-memzu-emails.php';
    require_once MEMZU_PATH . 'includes/class-memzu-forms.php';
    require_once MEMZU_PATH . 'includes/class-memzu-templates.php';
    require_once MEMZU_PATH . 'includes/class-memzu-placement.php';
    require_once MEMZU_PATH . 'includes/class-memzu-fields.php';
    require_once MEMZU_PATH . 'includes/class-memzu-users.php';
    require_once MEMZU_PATH . 'includes/class-memzu-registration.php';
    require_once MEMZU_PATH . 'includes/class-memzu-login.php';
    require_once MEMZU_PATH . 'includes/class-memzu-plans.php';
    require_once MEMZU_PATH . 'includes/class-memzu-memberships.php';
    require_once MEMZU_PATH . 'includes/class-memzu-payments.php';
    require_once MEMZU_PATH . 'includes/gateways/class-memzu-gateway-paypal.php';
    require_once MEMZU_PATH . 'includes/class-memzu-checkout.php';
    require_once MEMZU_PATH . 'includes/class-memzu-restrict.php';
    require_once MEMZU_PATH . 'includes/class-memzu-account.php';
    require_once MEMZU_PATH . 'includes/class-memzu-frontend.php';
    require_once MEMZU_PATH . 'includes/class-memzu-blocks.php';
    require_once MEMZU_PATH . 'includes/class-memzu-privacy.php';
    require_once MEMZU_PATH . 'includes/class-memzu-cron.php';
    require_once MEMZU_PATH . 'includes/class-memzu-rest.php';
    require_once MEMZU_PATH . 'includes/class-memzu-upsell.php';
    require_once MEMZU_PATH . 'includes/class-memzu-uninstall.php';
    if ( is_admin() ) {
        require_once MEMZU_PATH . 'includes/admin/class-memzu-admin.php';
        require_once MEMZU_PATH . 'includes/admin/class-memzu-metabox.php';
    }
    if ( !function_exists( 'memzu_fs' ) ) {
        /**
         * Freemius SDK instance.
         *
         * @return Freemius
         */
        function memzu_fs() {
            global $memzu_fs;
            if ( !isset( $memzu_fs ) ) {
                require_once MEMZU_PATH . 'vendor/freemius/wordpress-sdk/start.php';
                $memzu_fs = fs_dynamic_init( array(
                    'id'               => '44342',
                    'slug'             => 'memzu-membership',
                    'type'             => 'plugin',
                    'public_key'       => 'pk_151eb109f6d5232d287812f6465ae',
                    'is_premium'       => false,
                    'premium_suffix'   => 'Pro',
                    'has_addons'       => false,
                    'has_paid_plans'   => true,
                    'is_org_compliant' => true,
                    'trial'            => array(
                        'days'               => 7,
                        'is_require_payment' => true,
                    ),
                    'menu'             => array(
                        'slug' => 'memzu',
                    ),
                    'is_live'          => true,
                ) );
            }
            return $memzu_fs;
        }

        memzu_fs();
        // No trial banner in the WordPress admin; the trial is offered on Memzu's Go Pro page.
        memzu_fs()->add_filter( 'show_trial', '__return_false' );
        do_action( 'memzu_fs_loaded' );
    }
    memzu_fs()->add_action( 'after_uninstall', array('Memzu_Uninstall', 'cleanup') );
    register_activation_hook( __FILE__, array('Memzu_Install', 'activate') );
    register_deactivation_hook( __FILE__, array('Memzu_Install', 'deactivate') );
    add_action( 'plugins_loaded', 'memzu_boot' );
    /**
     * Starts every module.
     */
    function memzu_boot() {
        // Creating the default forms and pages needs rewrite rules, which exist only from 'init'.
        add_action( 'init', array('Memzu_Install', 'maybe_upgrade'), 1 );
        Memzu_Users::init();
        Memzu_Registration::init();
        Memzu_Login::init();
        Memzu_Memberships::init();
        Memzu_Payments::init();
        Memzu_Checkout::init();
        Memzu_Restrict::init();
        Memzu_Account::init();
        Memzu_Frontend::init();
        Memzu_Blocks::init();
        Memzu_Privacy::init();
        Memzu_Cron::init();
        Memzu_Rest::init();
        Memzu_Emails::init();
        Memzu_Upsell::init();
        if ( is_admin() ) {
            Memzu_Admin::init();
            Memzu_Metabox::init();
        }
    }

}