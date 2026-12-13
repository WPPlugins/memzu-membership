<?php
/**
 * Locked content: teaser + join box.
 *
 * @package Memzu
 * @var array $args { teaser, check, post, inline }
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}
$memzu_check    = $args['check'];
$memzu_settings = isset( $memzu_check['settings'] ) ? $memzu_check['settings'] : array();
$memzu_reason   = isset( $memzu_check['reason'] ) ? $memzu_check['reason'] : 'login';
$memzu_post     = $args['post'];
$memzu_back     = $memzu_post ? get_permalink( $memzu_post ) : home_url( '/' );
$memzu_custom   = ! empty( $memzu_settings['message'] ) ? $memzu_settings['message'] : memzu_get( 'restrict.message' );
$memzu_plans    = array();
if ( 'plan' === $memzu_reason || 'login' === $memzu_reason ) {
	$memzu_ids   = ! empty( $memzu_settings['plans'] ) ? $memzu_settings['plans'] : array();
	$memzu_plans = Memzu_Plans::all(
		array(
			'sellable'   => true,
			'status'     => 'active',
			'visibility' => $memzu_ids ? 'all' : 'public',
			'ids'        => $memzu_ids,
		)
	);
	if ( 'login' === $memzu_reason && ( empty( $memzu_settings['mode'] ) || 'plans' !== $memzu_settings['mode'] ) ) {
		$memzu_plans = array();
	}
}
/**
 * Heading and text on the locked box per reason: reason => array( title, text ).
 *
 * @param array $messages Messages.
 */
$memzu_messages = (array) apply_filters(
	'memzu_locked_messages',
	array(
		'login' => array( __( 'This is for members', 'memzu-membership' ), __( 'Log in or create a free account to keep reading.', 'memzu-membership' ) ),
		'plan'  => array( __( 'Unlock this with a membership', 'memzu-membership' ), __( 'Choose a plan below and get instant access.', 'memzu-membership' ) ),
		'role'  => array( __( 'You do not have access to this', 'memzu-membership' ), __( 'Your account type cannot open this content.', 'memzu-membership' ) ),
	)
);
$memzu_message = isset( $memzu_messages[ $memzu_reason ] ) ? $memzu_messages[ $memzu_reason ] : $memzu_messages['login'];
?>
<div class="mz-ui mz-locked<?php echo ! empty( $args['inline'] ) ? ' mz-locked--inline' : ''; ?>" data-reason="<?php echo esc_attr( $memzu_reason ); ?>">
	<?php if ( $args['teaser'] ) : ?>
		<div class="mz-locked__teaser"><p><?php echo esc_html( $args['teaser'] ); ?></p></div>
	<?php endif; ?>
	<div class="mz-locked__card">
		<div class="mz-locked__lock" aria-hidden="true">
			<svg viewBox="0 0 48 48"><rect class="mz-lock-body" x="10" y="21" width="28" height="21" rx="6"/><path class="mz-lock-shackle" d="M16 21v-5a8 8 0 0 1 16 0v5"/><circle class="mz-lock-hole" cx="24" cy="31" r="2.6"/></svg>
		</div>
		<h3 class="mz-locked__title"><?php echo esc_html( $memzu_message[0] ); ?></h3>
		<?php if ( $memzu_custom ) : ?>
			<div class="mz-locked__text"><?php echo wp_kses_post( wpautop( $memzu_custom ) ); ?></div>
		<?php else : ?>
			<p class="mz-locked__text"><?php echo esc_html( $memzu_message[1] ); ?></p>
		<?php endif; ?>

		<?php if ( ! empty( $memzu_check['unlock_at'] ) ) : ?>
			<div class="mz-countdown" data-until="<?php echo absint( $memzu_check['unlock_at'] ); ?>">
				<?php memzu_the_icon( 'calendar' ); ?>
				<span><?php echo esc_html( sprintf( /* translators: %s: date */ __( 'Unlocks on %s', 'memzu-membership' ), wp_date( get_option( 'date_format' ), $memzu_check['unlock_at'] ) ) ); ?></span>
			</div>
		<?php endif; ?>

		<?php if ( $memzu_plans ) : ?>
			<div class="mz-locked__plans">
				<?php foreach ( array_slice( $memzu_plans, 0, 3 ) as $memzu_plan ) : ?>
					<a class="mz-locked__plan" style="--mz-plan:<?php echo esc_attr( $memzu_plan['color'] ? $memzu_plan['color'] : 'var(--mz-accent)' ); ?>" href="<?php echo esc_url( memzu_page_url( 'checkout', array( 'plan' => $memzu_plan['slug'] ) ) ); ?>">
						<strong><?php echo esc_html( $memzu_plan['name'] ); ?></strong>
						<span><?php echo esc_html( $memzu_plan['price_label'] ); ?></span>
						<?php memzu_the_icon( 'arrow' ); ?>
					</a>
				<?php endforeach; ?>
			</div>
		<?php endif; ?>

		<?php if ( 'login' === $memzu_reason ) : ?>
			<div class="mz-row mz-row--center">
				<a class="mz-btn mz-btn--primary" href="<?php echo esc_url( memzu_page_url( 'login', array( 'redirect_to' => rawurlencode( $memzu_back ) ) ) ); ?>"><?php esc_html_e( 'Log in', 'memzu-membership' ); ?></a>
				<?php if ( memzu_get( 'registration.open', true ) ) : ?>
					<a class="mz-btn mz-btn--ghost" href="<?php echo esc_url( memzu_page_url( 'register' ) ); ?>"><?php esc_html_e( 'Create account', 'memzu-membership' ); ?></a>
				<?php endif; ?>
			</div>
		<?php elseif ( 'plan' === $memzu_reason && ! $memzu_plans ) : ?>
			<a class="mz-btn mz-btn--primary" href="<?php echo esc_url( memzu_page_url( 'plans' ) ); ?>"><?php esc_html_e( 'See plans', 'memzu-membership' ); ?></a>
		<?php endif; ?>
	</div>
</div>
