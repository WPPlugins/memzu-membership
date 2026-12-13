<?php
/**
 * Choose a new password from a reset link.
 *
 * @package Memzu
 * @var array $args { key, login, valid }
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}
?>
<div class="mz-ui mz-form-wrap mz-theme-clean mz-labels-top mz-has-card mz-animate mz-btn-full mz-align-center" style="--mz-width:440px">
	<?php if ( ! $args['valid'] ) : ?>
		<div class="mz-form mz-form--static">
			<header class="mz-form__head">
				<span class="mz-form__icon mz-form__icon--warn"><?php memzu_the_icon( 'x' ); ?></span>
				<h2 class="mz-form__title"><?php esc_html_e( 'This link has expired', 'memzu-membership' ); ?></h2>
				<p class="mz-form__sub"><?php esc_html_e( 'Reset links work once and only for a short time. Ask for a fresh one below.', 'memzu-membership' ); ?></p>
			</header>
			<a class="mz-btn mz-btn--primary mz-btn--block" href="<?php echo esc_url( memzu_page_url( 'login', array( 'memzu_action' => 'lost' ) ) ); ?>"><?php esc_html_e( 'Send a new link', 'memzu-membership' ); ?></a>
		</div>
	<?php else : ?>
		<form class="mz-form" data-type="reset" novalidate>
			<span class="mz-form__glow" aria-hidden="true"></span>
			<header class="mz-form__head">
				<span class="mz-form__icon"><?php memzu_the_icon( 'shield' ); ?></span>
				<h2 class="mz-form__title"><?php esc_html_e( 'Choose a new password', 'memzu-membership' ); ?></h2>
				<p class="mz-form__sub"><?php echo esc_html( sprintf( /* translators: %s: username */ __( 'For the account %s', 'memzu-membership' ), $args['login'] ) ); ?></p>
			</header>
			<div class="mz-alert" role="alert" hidden></div>
			<div class="mz-grid">
				<div class="mz-field mz-field--user_pass mz-w-full" data-field="pass1">
					<label class="mz-label" for="mz_pass1"><?php esc_html_e( 'New password', 'memzu-membership' ); ?></label>
					<div class="mz-control has-icon"><span class="mz-control__icon"><?php memzu_the_icon( 'lock' ); ?></span><input type="password" id="mz_pass1" name="pass1" autocomplete="new-password" data-strength="1" required placeholder=" "><button type="button" class="mz-reveal" aria-label="<?php esc_attr_e( 'Show password', 'memzu-membership' ); ?>"><?php memzu_the_icon( 'eye' ); ?></button></div>
					<div class="mz-strength" aria-live="polite"><div class="mz-strength__bars"><i></i><i></i><i></i><i></i></div><span class="mz-strength__label"></span></div>
					<p class="mz-error" role="alert" hidden></p>
				</div>
				<div class="mz-field mz-w-full" data-field="pass2">
					<label class="mz-label" for="mz_pass2"><?php esc_html_e( 'Repeat it', 'memzu-membership' ); ?></label>
					<div class="mz-control has-icon"><span class="mz-control__icon"><?php memzu_the_icon( 'lock' ); ?></span><input type="password" id="mz_pass2" name="pass2" autocomplete="new-password" data-confirm="1" required placeholder=" "></div>
					<p class="mz-error" role="alert" hidden></p>
				</div>
			</div>
			<div class="mz-form__actions">
				<button type="submit" class="mz-btn mz-btn--primary mz-submit"><span class="mz-btn__label"><?php esc_html_e( 'Save new password', 'memzu-membership' ); ?></span><span class="mz-btn__spinner" aria-hidden="true"></span><span class="mz-btn__check" aria-hidden="true"><svg viewBox="0 0 24 24"><path d="M5 12.5l4.5 4.5L19 7.5"/></svg></span></button>
			</div>
			<input type="hidden" name="action" value="memzu_reset">
			<input type="hidden" name="key" value="<?php echo esc_attr( $args['key'] ); ?>">
			<input type="hidden" name="login" value="<?php echo esc_attr( $args['login'] ); ?>">
		</form>
	<?php endif; ?>
</div>
