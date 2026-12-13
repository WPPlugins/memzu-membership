<?php
/**
 * Pricing table.
 *
 * @package Memzu
 * @var array $args { plans, heading, intro, current }
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}
$memzu_plans = $args['plans'];
?>
<div class="mz-ui mz-pricing">
	<?php if ( $args['heading'] || $args['intro'] ) : ?>
		<header class="mz-pricing__head">
			<?php if ( $args['heading'] ) : ?>
				<h2 class="mz-pricing__title"><?php echo esc_html( $args['heading'] ); ?></h2>
			<?php endif; ?>
			<?php if ( $args['intro'] ) : ?>
				<p class="mz-pricing__intro"><?php echo esc_html( $args['intro'] ); ?></p>
			<?php endif; ?>
		</header>
	<?php endif; ?>
	<?php if ( ! $memzu_plans ) : ?>
		<p class="mz-empty"><?php esc_html_e( 'No plans are available right now.', 'memzu-membership' ); ?></p>
	<?php else : ?>
		<div class="mz-pricing__grid" style="--mz-cols:<?php echo absint( min( 4, count( $memzu_plans ) ) ); ?>">
			<?php foreach ( $memzu_plans as $memzu_plan ) : ?>
				<?php
				$memzu_mine  = in_array( $memzu_plan['id'], (array) $args['current'], true );
				$memzu_price = Memzu_Plans::is_free( $memzu_plan ) ? __( 'Free', 'memzu-membership' ) : memzu_price( $memzu_plan['price'] );
				?>
				<article class="mz-plan<?php echo $memzu_plan['featured'] ? ' is-featured' : ''; ?><?php echo $memzu_mine ? ' is-current' : ''; ?>" style="--mz-plan:<?php echo esc_attr( $memzu_plan['color'] ? $memzu_plan['color'] : 'var(--mz-accent)' ); ?>">
					<span class="mz-plan__spot" aria-hidden="true"></span>
					<?php if ( $memzu_plan['featured'] ) : ?>
						<span class="mz-plan__ribbon"><?php memzu_the_icon( 'sparkle' ); ?><?php esc_html_e( 'Most popular', 'memzu-membership' ); ?></span>
					<?php endif; ?>
					<h3 class="mz-plan__name"><?php echo esc_html( $memzu_plan['name'] ); ?></h3>
					<?php if ( $memzu_plan['description'] ) : ?>
						<p class="mz-plan__desc"><?php echo esc_html( $memzu_plan['description'] ); ?></p>
					<?php endif; ?>
					<div class="mz-plan__price">
						<strong data-count="<?php echo esc_attr( $memzu_plan['price'] ); ?>"><?php echo esc_html( $memzu_price ); ?></strong>
						<span><?php echo esc_html( $memzu_plan['price_note'] ); ?></span>
					</div>
					<?php if ( $memzu_plan['extra'] ) : ?>
						<p class="mz-plan__extra"><?php echo esc_html( $memzu_plan['extra'] ); ?></p>
					<?php endif; ?>
					<?php if ( $memzu_plan['features'] ) : ?>
						<ul class="mz-plan__features">
							<?php foreach ( $memzu_plan['features'] as $memzu_feature ) : ?>
								<li><?php memzu_the_icon( 'check' ); ?><span><?php echo esc_html( $memzu_feature ); ?></span></li>
							<?php endforeach; ?>
						</ul>
					<?php endif; ?>
					<?php if ( $memzu_mine ) : ?>
						<a class="mz-btn mz-btn--ghost mz-btn--block" href="<?php echo esc_url( memzu_page_url( 'account', array( 'tab' => 'membership' ) ) ); ?>"><?php memzu_the_icon( 'check' ); ?><?php esc_html_e( 'Your current plan', 'memzu-membership' ); ?></a>
					<?php else : ?>
						<a class="mz-btn mz-btn--primary mz-btn--block mz-plan__cta" href="<?php echo esc_url( is_user_logged_in() ? memzu_page_url( 'checkout', array( 'plan' => $memzu_plan['slug'] ) ) : memzu_page_url( 'register', array( 'plan' => $memzu_plan['slug'] ) ) ); ?>">
							<?php echo esc_html( $memzu_plan['cta'] ); ?>
							<?php memzu_the_icon( 'arrow' ); ?>
						</a>
					<?php endif; ?>
				</article>
			<?php endforeach; ?>
		</div>
	<?php endif; ?>
</div>
