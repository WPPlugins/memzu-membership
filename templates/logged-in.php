<?php
/**
 * Shown on login/register pages to members who are already logged in.
 *
 * @package Memzu
 * @var array $args { @type WP_User $user }
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}
$memzu_user = $args['user'];
?>
<div class="mz-ui mz-card mz-signed-in">
	<img class="mz-avatar mz-avatar--lg" src="<?php echo esc_url( get_avatar_url( $memzu_user->ID, array( 'size' => 128 ) ) ); ?>" alt="">
	<div>
		<p class="mz-eyebrow"><?php esc_html_e( 'You are logged in', 'memzu-membership' ); ?></p>
		<h3 class="mz-signed-in__name"><?php echo esc_html( $memzu_user->display_name ); ?></h3>
		<div class="mz-row">
			<a class="mz-btn mz-btn--primary" href="<?php echo esc_url( memzu_page_url( 'account' ) ); ?>"><?php esc_html_e( 'Go to my account', 'memzu-membership' ); ?><?php memzu_the_icon( 'arrow' ); ?></a>
			<a class="mz-btn mz-btn--ghost" href="<?php echo esc_url( wp_logout_url( memzu_page_url( 'login' ) ) ); ?>"><?php esc_html_e( 'Log out', 'memzu-membership' ); ?></a>
		</div>
	</div>
</div>
