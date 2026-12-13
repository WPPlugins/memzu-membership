<?php
/**
 * After checkout.
 *
 * @package Memzu
 * @var array $args { payment, plan }
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}
$memzu_payment = $args['payment'];
$memzu_plan    = $args['plan'];
$memzu_status  = $memzu_payment['status'];
/**
 * Content another plugin shows after checkout instead of the default text. Built from escaped parts.
 *
 * @param string $html    HTML.
 * @param array  $payment Payment.
 * @param array  $plan    Plan.
 */
$memzu_custom  = (string) apply_filters( 'memzu_checkout_done_content', '', $memzu_payment, $memzu_plan );
?>
<div class="mz-ui mz-done mz-done--<?php echo esc_attr( '' !== $memzu_custom ? 'pending' : $memzu_status ); ?>" style="--mz-plan:<?php echo esc_attr( $memzu_plan && $memzu_plan['color'] ? $memzu_plan['color'] : 'var(--mz-accent)' ); ?>">
	<?php if ( '' !== $memzu_custom ) : ?>
		<?php echo $memzu_custom; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Built from escaped parts by the extension. ?>
	<?php elseif ( 'completed' === $memzu_status ) : ?>
		<div class="mz-success__badge mz-burst" aria-hidden="true"><svg viewBox="0 0 52 52"><circle cx="26" cy="26" r="24"/><path d="M15 27l7 7 15-15"/></svg></div>
		<h2 class="mz-done__title"><?php echo esc_html( sprintf( /* translators: %s: plan */ __( 'Welcome to %s!', 'memzu-membership' ), $memzu_plan ? $memzu_plan['name'] : '' ) ); ?></h2>
		<p class="mz-done__text"><?php echo $memzu_payment['amount'] > 0 ? esc_html( sprintf( /* translators: %s: amount */ __( 'Your payment of %s went through and your membership is active.', 'memzu-membership' ), $memzu_payment['amount_label'] ) ) : esc_html__( 'Your membership is active. Enjoy!', 'memzu-membership' ); ?></p>
	<?php else : ?>
		<div class="mz-done__icon mz-done__icon--wait" aria-hidden="true"><span class="mz-btn__spinner"></span></div>
		<h2 class="mz-done__title"><?php esc_html_e( 'We are confirming your payment', 'memzu-membership' ); ?></h2>
		<p class="mz-done__text"><?php esc_html_e( 'This usually takes a few seconds. Refresh this page, or check your account in a minute.', 'memzu-membership' ); ?></p>
	<?php endif; ?>
	<div class="mz-row mz-row--center">
		<a class="mz-btn mz-btn--primary" href="<?php echo esc_url( $memzu_plan && $memzu_plan['redirect_url'] && 'completed' === $memzu_status ? $memzu_plan['redirect_url'] : memzu_page_url( 'account' ) ); ?>"><?php esc_html_e( 'Go to my account', 'memzu-membership' ); ?><?php memzu_the_icon( 'arrow' ); ?></a>
		<?php if ( $memzu_payment['amount'] > 0 ) : ?>
			<a class="mz-btn mz-btn--ghost" href="<?php echo esc_url( $memzu_payment['invoice_url'] ); ?>" target="_blank" rel="noopener"><?php memzu_the_icon( 'receipt' ); ?><?php esc_html_e( 'Invoice', 'memzu-membership' ); ?></a>
		<?php endif; ?>
	</div>
</div>
