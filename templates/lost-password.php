<?php
/**
 * Lost password request.
 *
 * @package Memzu
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}
?>
<div class="mz-ui mz-form-wrap mz-theme-clean mz-labels-top mz-has-card mz-animate mz-btn-full mz-align-center" style="--mz-width:440px">
	<form class="mz-form" data-type="lost" novalidate>
		<span class="mz-form__glow" aria-hidden="true"></span>
		<header class="mz-form__head">
			<span class="mz-form__icon"><?php memzu_the_icon( 'lock' ); ?></span>
			<h2 class="mz-form__title"><?php esc_html_e( 'Forgot your password?', 'memzu-membership' ); ?></h2>
			<p class="mz-form__sub"><?php esc_html_e( 'Enter your username or email and we will send you a link to choose a new one.', 'memzu-membership' ); ?></p>
		</header>
		<div class="mz-alert" role="alert" hidden></div>
		<div class="mz-grid">
			<div class="mz-field mz-w-full" data-field="login">
				<label class="mz-label" for="mz_lost_login"><?php esc_html_e( 'Username or email', 'memzu-membership' ); ?></label>
				<div class="mz-control has-icon"><span class="mz-control__icon"><?php memzu_the_icon( 'mail' ); ?></span><input type="text" id="mz_lost_login" name="login" autocomplete="username" required placeholder=" "></div>
				<p class="mz-error" role="alert" hidden></p>
			</div>
		</div>
		<div class="mz-form__actions">
			<button type="submit" class="mz-btn mz-btn--primary mz-submit"><span class="mz-btn__label"><?php esc_html_e( 'Send reset link', 'memzu-membership' ); ?></span><span class="mz-btn__spinner" aria-hidden="true"></span><span class="mz-btn__check" aria-hidden="true"><svg viewBox="0 0 24 24"><path d="M5 12.5l4.5 4.5L19 7.5"/></svg></span></button>
		</div>
		<p class="mz-form__foot"><a class="mz-link" href="<?php echo esc_url( memzu_page_url( 'login' ) ); ?>"><?php memzu_the_icon( 'back' ); ?> <?php esc_html_e( 'Back to log in', 'memzu-membership' ); ?></a></p>
		<input type="hidden" name="action" value="memzu_lost">
		<?php do_action( 'memzu_form_hidden_fields', 'lost' ); /** This action is documented in includes/class-memzu-frontend.php */ ?>
	</form>
</div>
