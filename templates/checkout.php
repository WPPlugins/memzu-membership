<?php
/**
 * Checkout.
 *
 * @package Memzu
 * @var array $args { plan, quote, gateways, renewal, current, cancelled }
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}
$memzu_plan  = $args['plan'];
$memzu_quote = $args['quote'];
$memzu_free  = Memzu_Plans::is_free( $memzu_plan );
$memzu_gw    = $args['gateways'];
/**
 * Icon and one-line hint for each payment method at checkout.
 *
 * @param array $display id => array( icon, hint ).
 */
$memzu_display = (array) apply_filters(
	'memzu_gateway_display',
	array(
		'paypal' => array( 'paypal', __( 'Pay with your PayPal balance or card', 'memzu-membership' ) ),
	)
);
?>
<div class="mz-ui mz-checkout" data-plan="<?php echo absint( $memzu_plan['id'] ); ?>" data-renew="<?php echo $args['renewal'] ? absint( $args['renewal']['id'] ) : 0; ?>" style="--mz-plan:<?php echo esc_attr( $memzu_plan['color'] ? $memzu_plan['color'] : 'var(--mz-accent)' ); ?>">
	<?php if ( $args['cancelled'] ) : ?>
		<div class="mz-notice mz-notice--info" role="status"><?php esc_html_e( 'Payment cancelled — nothing was charged. You can try again whenever you are ready.', 'memzu-membership' ); ?></div>
	<?php endif; ?>

	<div class="mz-checkout__grid">
		<aside class="mz-checkout__summary">
			<div class="mz-summary">
				<span class="mz-summary__orb" aria-hidden="true"></span>
				<p class="mz-eyebrow"><?php echo $args['renewal'] ? esc_html__( 'Renewing', 'memzu-membership' ) : esc_html__( 'You are joining', 'memzu-membership' ); ?></p>
				<h2 class="mz-summary__plan"><?php echo esc_html( $memzu_plan['name'] ); ?></h2>
				<p class="mz-summary__price"><?php echo esc_html( $memzu_plan['price_label'] ); ?></p>
				<?php if ( $memzu_plan['description'] ) : ?>
					<p class="mz-summary__desc"><?php echo esc_html( $memzu_plan['description'] ); ?></p>
				<?php endif; ?>
				<?php if ( $memzu_plan['features'] ) : ?>
					<ul class="mz-summary__features">
						<?php foreach ( $memzu_plan['features'] as $memzu_feature ) : ?>
							<li><?php memzu_the_icon( 'check' ); ?><?php echo esc_html( $memzu_feature ); ?></li>
						<?php endforeach; ?>
					</ul>
				<?php endif; ?>

				<dl class="mz-totals" aria-live="polite">
					<?php
					/**
					 * Prints extra lines above the subtotal.
					 *
					 * @param array $quote Quote.
					 * @param array $plan  Plan.
					 */
					do_action( 'memzu_checkout_totals_before', $memzu_quote, $memzu_plan );
					?>
					<div class="mz-totals__row"><dt><?php esc_html_e( 'Subtotal', 'memzu-membership' ); ?></dt><dd data-q="subtotal"><?php echo esc_html( $memzu_quote['labels']['subtotal'] ); ?></dd></div>
					<?php
					/**
					 * Prints extra lines between the subtotal and the total.
					 *
					 * @param array $quote Quote.
					 * @param array $plan  Plan.
					 */
					do_action( 'memzu_checkout_totals', $memzu_quote, $memzu_plan );
					?>
					<div class="mz-totals__row mz-totals__row--total"><dt><?php esc_html_e( 'Due today', 'memzu-membership' ); ?></dt><dd data-q="total"><?php echo esc_html( $memzu_quote['labels']['total'] ); ?></dd></div>
					<?php if ( $memzu_quote['note'] ) : ?>
						<p class="mz-totals__then" data-q="note"><?php echo esc_html( $memzu_quote['note'] ); ?></p>
					<?php endif; ?>
				</dl>
			</div>
		</aside>

		<section class="mz-checkout__pay">
			<?php if ( ! is_user_logged_in() ) : ?>
				<div class="mz-auth-switch" data-tabs>
					<div class="mz-segment" role="tablist">
						<button type="button" role="tab" class="is-active" aria-selected="true" data-tab="register"><?php esc_html_e( 'Create account', 'memzu-membership' ); ?></button>
						<button type="button" role="tab" aria-selected="false" data-tab="login"><?php esc_html_e( 'I have an account', 'memzu-membership' ); ?></button>
						<span class="mz-segment__pill" aria-hidden="true"></span>
					</div>
					<div class="mz-auth-switch__panel" data-panel="register">
						<?php echo Memzu_Frontend::render_form( Memzu_Forms::default_id( 'register' ), array( 'plan' => $memzu_plan['slug'] ) ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Escaped inside. ?>
					</div>
					<div class="mz-auth-switch__panel" data-panel="login" hidden>
						<?php echo Memzu_Frontend::render_form( Memzu_Forms::default_id( 'login' ), array( 'redirect' => memzu_page_url( 'checkout', array( 'plan' => $memzu_plan['slug'] ) ) ) ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Escaped inside. ?>
					</div>
				</div>
			<?php else : ?>
				<form class="mz-pay" novalidate>
					<?php if ( $args['current'] && $args['current']['plan_id'] !== $memzu_plan['id'] && Memzu_Memberships::one_plan_per_member() ) : ?>
						<div class="mz-notice mz-notice--info"><?php echo esc_html( sprintf( /* translators: 1: current plan, 2: new plan */ __( 'You are switching from %1$s to %2$s. Your current plan ends when the new one starts.', 'memzu-membership' ), $args['current']['plan_name'], $memzu_plan['name'] ) ); ?></div>
					<?php endif; ?>

					<?php if ( ! $memzu_free ) : ?>
						<?php
						/**
						 * Prints extra checkout parts above the payment methods.
						 *
						 * @param array $plan  Plan.
						 * @param array $quote Quote.
						 */
						do_action( 'memzu_checkout_before_gateways', $memzu_plan, $memzu_quote );
						?>

						<fieldset class="mz-gateways">
							<legend class="mz-label"><?php esc_html_e( 'Payment method', 'memzu-membership' ); ?></legend>
							<?php if ( ! $memzu_gw ) : ?>
								<p class="mz-notice mz-notice--error"><?php esc_html_e( 'Payments are not set up yet. Please contact the site owner.', 'memzu-membership' ); ?></p>
							<?php endif; ?>
							<?php $memzu_first = true; ?>
							<?php foreach ( $memzu_gw as $memzu_id => $memzu_label ) : ?>
								<label class="mz-gateway">
									<input type="radio" name="gateway" value="<?php echo esc_attr( $memzu_id ); ?>"<?php checked( $memzu_first ); ?>>
									<span class="mz-gateway__icon"><?php memzu_the_icon( isset( $memzu_display[ $memzu_id ] ) ? $memzu_display[ $memzu_id ][0] : 'card' ); ?></span>
									<span class="mz-gateway__body"><strong><?php echo esc_html( $memzu_label ); ?></strong><small><?php echo esc_html( isset( $memzu_display[ $memzu_id ] ) ? $memzu_display[ $memzu_id ][1] : '' ); ?></small></span>
									<span class="mz-gateway__radio" aria-hidden="true"></span>
								</label>
								<?php $memzu_first = false; ?>
							<?php endforeach; ?>
						</fieldset>
					<?php endif; ?>

					<?php if ( memzu_get( 'payments.terms_text' ) ) : ?>
						<label class="mz-check mz-check--sm" data-field="terms"><input type="checkbox" name="terms" value="1"><span class="mz-check__box" aria-hidden="true"><?php memzu_the_icon( 'check' ); ?></span><span class="mz-check__text"><?php echo wp_kses_post( memzu_get( 'payments.terms_text' ) ); ?></span></label>
					<?php endif; ?>

					<div class="mz-alert" role="alert" hidden></div>

					<button type="submit" class="mz-btn mz-btn--primary mz-btn--block mz-btn--lg mz-submit"<?php echo ! $memzu_free && ! $memzu_gw ? ' disabled' : ''; ?>>
						<span class="mz-btn__label">
							<?php
							if ( $memzu_free ) {
								esc_html_e( 'Join for free', 'memzu-membership' );
							} elseif ( $memzu_quote['button'] ) {
								echo esc_html( $memzu_quote['button'] );
							} else {
								/* translators: %s: amount */
								echo esc_html( sprintf( __( 'Pay %s', 'memzu-membership' ), $memzu_quote['labels']['total'] ) );
							}
							?>
						</span>
						<span class="mz-btn__spinner" aria-hidden="true"></span>
						<span class="mz-btn__check" aria-hidden="true"><svg viewBox="0 0 24 24"><path d="M5 12.5l4.5 4.5L19 7.5"/></svg></span>
					</button>
					<p class="mz-secure"><?php memzu_the_icon( 'shield' ); ?><?php esc_html_e( 'Secure checkout. Cancel any time from your account.', 'memzu-membership' ); ?></p>
				</form>
			<?php endif; ?>
		</section>
	</div>
</div>
