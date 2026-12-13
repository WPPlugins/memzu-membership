<?php
/**
 * Member account area.
 *
 * @package Memzu
 * @var array $args { user, tab, schema, values, memberships, payments, completion, plans }
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

$memzu_user   = $args['user'];
$memzu_ms     = $args['memberships'];
$memzu_active = null;
foreach ( $memzu_ms as $memzu_m ) {
	if ( $memzu_m['has_access'] ) {
		$memzu_active = $memzu_m;
		break;
	}
}
$memzu_pending = array_values(
	array_filter(
		$memzu_ms,
		static function ( $m ) {
			return 'pending' === $m['status'];
		}
	)
);
$memzu_tabs    = array(
	'overview'   => array( __( 'Overview', 'memzu-membership' ), 'home' ),
	'profile'    => array( __( 'Profile', 'memzu-membership' ), 'user' ),
	'membership' => array( __( 'Membership', 'memzu-membership' ), 'crown' ),
	'payments'   => array( __( 'Payments', 'memzu-membership' ), 'receipt' ),
	'security'   => array( __( 'Security', 'memzu-membership' ), 'shield' ),
	'privacy'    => array( __( 'Privacy', 'memzu-membership' ), 'eye' ),
);
$memzu_tab     = isset( $memzu_tabs[ $args['tab'] ] ) ? $args['tab'] : 'overview';
$memzu_color   = $memzu_active && $memzu_active['plan_color'] ? $memzu_active['plan_color'] : 'var(--mz-accent)';
$memzu_status  = Memzu_Memberships::statuses();
$memzu_last    = get_user_meta( $memzu_user->ID, 'memzu_last_login', true );
$memzu_number  = str_pad( (string) $memzu_user->ID, 6, '0', STR_PAD_LEFT );
$memzu_circ    = 2 * M_PI * 22;
?>
<div class="mz-ui mz-account" data-tab="<?php echo esc_attr( $memzu_tab ); ?>" style="--mz-plan:<?php echo esc_attr( $memzu_color ); ?>">
	<aside class="mz-account__side">
		<div class="mz-account__me">
			<div class="mz-ring" style="--mz-pct:<?php echo absint( $args['completion'] ); ?>" title="<?php echo esc_attr( sprintf( /* translators: %d: percent */ __( 'Profile %d%% complete', 'memzu-membership' ), $args['completion'] ) ); ?>">
				<svg viewBox="0 0 50 50" aria-hidden="true"><circle class="mz-ring__track" cx="25" cy="25" r="22"/><circle class="mz-ring__bar" cx="25" cy="25" r="22" style="stroke-dasharray:<?php echo esc_attr( round( $memzu_circ, 2 ) ); ?>;stroke-dashoffset:<?php echo esc_attr( round( $memzu_circ * ( 1 - $args['completion'] / 100 ), 2 ) ); ?>"/></svg>
				<img class="mz-avatar" data-me-avatar src="<?php echo esc_url( get_avatar_url( $memzu_user->ID, array( 'size' => 128 ) ) ); ?>" alt="">
			</div>
			<div>
				<strong class="mz-account__name" data-me-name><?php echo esc_html( $memzu_user->display_name ); ?></strong>
				<span class="mz-account__email"><?php echo esc_html( $memzu_user->user_email ); ?></span>
			</div>
		</div>
		<nav class="mz-account__nav" aria-label="<?php esc_attr_e( 'Account', 'memzu-membership' ); ?>">
			<span class="mz-account__pill" aria-hidden="true"></span>
			<?php foreach ( $memzu_tabs as $memzu_key => $memzu_t ) : ?>
				<a href="<?php echo esc_url( add_query_arg( 'tab', $memzu_key, memzu_page_url( 'account' ) ) ); ?>" data-tab="<?php echo esc_attr( $memzu_key ); ?>" class="<?php echo $memzu_key === $memzu_tab ? 'is-active' : ''; ?>"<?php echo $memzu_key === $memzu_tab ? ' aria-current="page"' : ''; ?>><?php memzu_the_icon( $memzu_t[1] ); ?><span><?php echo esc_html( $memzu_t[0] ); ?></span></a>
			<?php endforeach; ?>
			<a href="<?php echo esc_url( wp_logout_url( memzu_page_url( 'login' ) ) ); ?>" class="mz-account__logout"><?php memzu_the_icon( 'logout' ); ?><span><?php esc_html_e( 'Log out', 'memzu-membership' ); ?></span></a>
		</nav>
	</aside>

	<div class="mz-account__main">
		<?php /* ---------------- Overview ---------------- */ ?>
		<section class="mz-panel" data-panel="overview"<?php echo 'overview' === $memzu_tab ? '' : ' hidden'; ?>>
			<header class="mz-panel__head">
				<h2><?php echo esc_html( sprintf( /* translators: %s: name */ __( 'Hi, %s', 'memzu-membership' ), $memzu_user->first_name ? $memzu_user->first_name : $memzu_user->display_name ) ); ?> <span class="mz-wave" aria-hidden="true">👋</span></h2>
				<p><?php esc_html_e( 'Here is everything about your membership in one place.', 'memzu-membership' ); ?></p>
			</header>

			<?php
			// phpcs:ignore WordPress.Security.NonceVerification.Recommended -- Display only: picks one of two fixed messages.
			$memzu_notice = isset( $_GET['memzu_notice'] ) ? sanitize_key( wp_unslash( $_GET['memzu_notice'] ) ) : '';
			?>
			<?php if ( 'email_changed' === $memzu_notice ) : ?>
				<div class="mz-notice mz-notice--success" role="status"><?php esc_html_e( 'Your new email address is confirmed.', 'memzu-membership' ); ?></div>
			<?php elseif ( 'email_failed' === $memzu_notice ) : ?>
				<div class="mz-notice mz-notice--error" role="alert"><?php esc_html_e( 'This email change link is not valid or has expired. Change your email again to get a new link.', 'memzu-membership' ); ?></div>
			<?php endif; ?>

			<?php if ( $memzu_pending ) : ?>
				<?php foreach ( $memzu_pending as $memzu_p ) : ?>
					<div class="mz-notice mz-notice--info mz-notice--action">
						<span><?php echo esc_html( sprintf( /* translators: %s: plan */ __( 'Your %s membership is waiting for payment.', 'memzu-membership' ), $memzu_p['plan_name'] ) ); ?></span>
						<?php $memzu_pp = Memzu_Plans::get( $memzu_p['plan_id'] ); ?>
						<?php if ( $memzu_pp ) : ?>
							<a class="mz-btn mz-btn--primary mz-btn--sm" href="<?php echo esc_url( memzu_page_url( 'checkout', array( 'plan' => $memzu_pp['slug'] ) ) ); ?>"><?php esc_html_e( 'Complete payment', 'memzu-membership' ); ?></a>
						<?php endif; ?>
					</div>
				<?php endforeach; ?>
			<?php endif; ?>

			<div class="mz-overview">
				<?php if ( memzu_get( 'account.show_pass_card', true ) ) : ?>
					<div class="mz-pass-wrap">
						<div class="mz-pass" tabindex="0" aria-label="<?php esc_attr_e( 'Membership card', 'memzu-membership' ); ?>">
							<span class="mz-pass__shine" aria-hidden="true"></span>
							<span class="mz-pass__grid" aria-hidden="true"></span>
							<div class="mz-pass__top">
								<span class="mz-pass__site"><?php echo esc_html( get_bloginfo( 'name' ) ); ?></span>
								<span class="mz-pass__chip" aria-hidden="true"></span>
							</div>
							<div class="mz-pass__plan"><?php echo esc_html( $memzu_active ? $memzu_active['plan_name'] : __( 'Member', 'memzu-membership' ) ); ?></div>
							<div class="mz-pass__number">MZ <?php echo esc_html( substr( $memzu_number, 0, 3 ) . ' ' . substr( $memzu_number, 3 ) ); ?></div>
							<div class="mz-pass__bottom">
								<div><small><?php esc_html_e( 'Member', 'memzu-membership' ); ?></small><strong><?php echo esc_html( $memzu_user->display_name ); ?></strong></div>
								<div><small><?php esc_html_e( 'Since', 'memzu-membership' ); ?></small><strong><?php echo esc_html( wp_date( 'm/y', strtotime( $memzu_user->user_registered . ' UTC' ) ) ); ?></strong></div>
								<div><small><?php echo $memzu_active && $memzu_active['expires_raw'] ? ( $memzu_active['auto_renew'] ? esc_html__( 'Renews', 'memzu-membership' ) : esc_html__( 'Valid thru', 'memzu-membership' ) ) : esc_html__( 'Valid', 'memzu-membership' ); ?></small><strong><?php echo esc_html( $memzu_active && $memzu_active['expires_raw'] ? memzu_date( $memzu_active['expires_raw'], 'm/y' ) : '∞' ); ?></strong></div>
							</div>
						</div>
					</div>
				<?php endif; ?>

				<div class="mz-stats">
					<div class="mz-stat">
						<span class="mz-stat__label"><?php esc_html_e( 'Plan', 'memzu-membership' ); ?></span>
						<strong class="mz-stat__value"><?php echo esc_html( $memzu_active ? $memzu_active['plan_name'] : __( 'None yet', 'memzu-membership' ) ); ?></strong>
						<?php if ( $memzu_active ) : ?>
							<span class="mz-status mz-status--<?php echo esc_attr( $memzu_active['status'] ); ?>"><?php echo esc_html( $memzu_status[ $memzu_active['status'] ] ); ?></span>
						<?php else : ?>
							<a class="mz-link" href="<?php echo esc_url( memzu_page_url( 'plans' ) ); ?>"><?php esc_html_e( 'Browse plans', 'memzu-membership' ); ?></a>
						<?php endif; ?>
					</div>
					<div class="mz-stat">
						<span class="mz-stat__label"><?php esc_html_e( 'Days left', 'memzu-membership' ); ?></span>
						<strong class="mz-stat__value" data-count="<?php echo $memzu_active && null !== $memzu_active['days_left'] ? absint( $memzu_active['days_left'] ) : ''; ?>"><?php echo $memzu_active && null !== $memzu_active['days_left'] ? absint( $memzu_active['days_left'] ) : '∞'; ?></strong>
						<span class="mz-stat__hint"><?php echo $memzu_active && $memzu_active['auto_renew'] ? esc_html__( 'Renews automatically', 'memzu-membership' ) : ( $memzu_active && $memzu_active['expires_raw'] ? esc_html__( 'Renew before it ends', 'memzu-membership' ) : esc_html__( 'No end date', 'memzu-membership' ) ); ?></span>
					</div>
					<div class="mz-stat">
						<span class="mz-stat__label"><?php esc_html_e( 'Profile', 'memzu-membership' ); ?></span>
						<strong class="mz-stat__value"><span data-count="<?php echo absint( $args['completion'] ); ?>" data-me-completion><?php echo absint( $args['completion'] ); ?></span>%</strong>
						<?php if ( $args['completion'] < 100 ) : ?>
							<a class="mz-link" href="<?php echo esc_url( add_query_arg( 'tab', 'profile', memzu_page_url( 'account' ) ) ); ?>" data-go="profile"><?php esc_html_e( 'Complete profile', 'memzu-membership' ); ?></a>
						<?php else : ?>
							<span class="mz-stat__hint"><?php esc_html_e( 'Looking great', 'memzu-membership' ); ?></span>
						<?php endif; ?>
					</div>
				</div>
			</div>

			<div class="mz-quick">
				<?php
				/**
				 * Prints extra quick links on the account overview.
				 *
				 * @param WP_User $user Member.
				 */
				do_action( 'memzu_account_quick_links', $memzu_user );
				?>
				<a href="<?php echo esc_url( add_query_arg( 'tab', 'security', memzu_page_url( 'account' ) ) ); ?>" data-go="security" class="mz-quick__item"><?php memzu_the_icon( 'shield' ); ?><span><?php esc_html_e( 'Security settings', 'memzu-membership' ); ?></span><?php memzu_the_icon( 'arrow' ); ?></a>
			</div>
		</section>

		<?php /* ---------------- Profile ---------------- */ ?>
		<section class="mz-panel" data-panel="profile"<?php echo 'profile' === $memzu_tab ? '' : ' hidden'; ?>>
			<header class="mz-panel__head">
				<h2><?php esc_html_e( 'Your profile', 'memzu-membership' ); ?></h2>
				<p><?php esc_html_e( 'This is what other members see on your profile.', 'memzu-membership' ); ?></p>
			</header>
			<form class="mz-form mz-form--plain" data-type="profile" novalidate enctype="multipart/form-data">
				<div class="mz-alert" role="alert" hidden></div>
				<div class="mz-grid">
					<?php
					foreach ( $args['schema']['fields'] as $memzu_field ) {
						$memzu_field_html = Memzu_Fields::render(
							$memzu_field,
							array(
								'context' => 'profile',
								'values'  => $args['values'],
								'user_id' => $memzu_user->ID,
							)
						);
						echo $memzu_field_html; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Field markup; every value is escaped inside Memzu_Fields::render().
					}
					?>
				</div>
				<div class="mz-form__actions mz-form__actions--end">
					<button type="submit" class="mz-btn mz-btn--primary mz-submit"><span class="mz-btn__label"><?php esc_html_e( 'Save changes', 'memzu-membership' ); ?></span><span class="mz-btn__spinner" aria-hidden="true"></span><span class="mz-btn__check" aria-hidden="true"><svg viewBox="0 0 24 24"><path d="M5 12.5l4.5 4.5L19 7.5"/></svg></span></button>
				</div>
				<input type="hidden" name="action" value="memzu_profile">
			</form>
			<?php
			/**
			 * Prints extra settings under the profile form.
			 *
			 * @param WP_User $user Member.
			 */
			do_action( 'memzu_account_profile_after', $memzu_user );
			?>
		</section>

		<?php /* ---------------- Membership ---------------- */ ?>
		<section class="mz-panel" data-panel="membership"<?php echo 'membership' === $memzu_tab ? '' : ' hidden'; ?>>
			<header class="mz-panel__head">
				<h2><?php esc_html_e( 'Membership', 'memzu-membership' ); ?></h2>
				<p><?php esc_html_e( 'Your plans, renewals and upgrades.', 'memzu-membership' ); ?></p>
			</header>
			<?php if ( ! $memzu_ms ) : ?>
				<div class="mz-empty-state">
					<?php memzu_the_icon( 'crown' ); ?>
					<h3><?php esc_html_e( 'No membership yet', 'memzu-membership' ); ?></h3>
					<p><?php esc_html_e( 'Pick a plan to unlock members-only content.', 'memzu-membership' ); ?></p>
					<a class="mz-btn mz-btn--primary" href="<?php echo esc_url( memzu_page_url( 'plans' ) ); ?>"><?php esc_html_e( 'See plans', 'memzu-membership' ); ?></a>
				</div>
			<?php else : ?>
				<div class="mz-mlist">
					<?php foreach ( $memzu_ms as $memzu_m ) : ?>
						<?php
						$memzu_plan  = Memzu_Plans::get( $memzu_m['plan_id'] );
						$memzu_total = $memzu_m['started_raw'] && $memzu_m['expires_raw'] ? max( 1, strtotime( $memzu_m['expires_raw'] ) - strtotime( $memzu_m['started_raw'] ) ) : 0;
						$memzu_used  = $memzu_total ? min( 100, max( 0, round( ( time() - strtotime( $memzu_m['started_raw'] . ' UTC' ) ) / $memzu_total * 100 ) ) ) : 0;
						?>
						<article class="mz-mcard<?php echo $memzu_m['has_access'] ? ' is-live' : ''; ?>" style="--mz-plan:<?php echo esc_attr( $memzu_m['plan_color'] ? $memzu_m['plan_color'] : 'var(--mz-accent)' ); ?>">
							<div class="mz-mcard__head">
								<span class="mz-mcard__dot" aria-hidden="true"></span>
								<div>
									<strong><?php echo esc_html( $memzu_m['plan_name'] ); ?></strong>
									<small><?php echo esc_html( $memzu_m['price_label'] ); ?></small>
								</div>
								<span class="mz-status mz-status--<?php echo esc_attr( $memzu_m['status'] ); ?>"><?php echo esc_html( $memzu_status[ $memzu_m['status'] ] ); ?></span>
							</div>
							<?php if ( $memzu_m['has_access'] && $memzu_total ) : ?>
								<div class="mz-meter" role="img" aria-label="<?php echo esc_attr( sprintf( /* translators: %d: days */ __( '%d days left', 'memzu-membership' ), $memzu_m['days_left'] ) ); ?>"><span style="--mz-pct:<?php echo absint( $memzu_used ); ?>%"></span></div>
							<?php endif; ?>
							<dl class="mz-mcard__facts">
								<?php if ( $memzu_m['started_raw'] ) : ?>
									<div><dt><?php esc_html_e( 'Started', 'memzu-membership' ); ?></dt><dd><?php echo esc_html( memzu_date( $memzu_m['started_raw'] ) ); ?></dd></div>
								<?php endif; ?>
								<div><dt><?php echo $memzu_m['auto_renew'] ? esc_html__( 'Renews', 'memzu-membership' ) : esc_html__( 'Ends', 'memzu-membership' ); ?></dt><dd><?php echo esc_html( $memzu_m['expires_raw'] ? memzu_date( $memzu_m['expires_raw'] ) : __( 'Never', 'memzu-membership' ) ); ?></dd></div>
								<?php if ( $memzu_m['gateway'] ) : ?>
									<div><dt><?php esc_html_e( 'Paid with', 'memzu-membership' ); ?></dt><dd><?php echo esc_html( Memzu_Payments::gateway_label( $memzu_m['gateway'] ) ); ?></dd></div>
								<?php endif; ?>
							</dl>
							<div class="mz-mcard__actions">
								<?php if ( $memzu_plan && 'free' !== $memzu_plan['type'] && ( in_array( $memzu_m['status'], array( 'cancelled', 'expired' ), true ) || ( $memzu_m['has_access'] && ! $memzu_m['auto_renew'] && $memzu_m['expires_raw'] ) ) ) : ?>
									<a class="mz-btn mz-btn--primary mz-btn--sm" href="<?php echo esc_url( memzu_page_url( 'checkout', array( 'plan' => $memzu_plan['slug'], 'renew' => $memzu_m['id'] ) ) ); ?>"><?php esc_html_e( 'Renew', 'memzu-membership' ); ?></a>
								<?php endif; ?>
								<?php if ( in_array( $memzu_m['status'], Memzu_Memberships::live_statuses(), true ) ) : ?>
									<button type="button" class="mz-btn mz-btn--ghost mz-btn--sm mz-btn--danger" data-cancel="<?php echo absint( $memzu_m['id'] ); ?>" data-confirm="<?php echo esc_attr( $memzu_m['expires_raw'] ? sprintf( /* translators: %s: date */ __( 'Cancel this membership? You keep access until %s.', 'memzu-membership' ), memzu_date( $memzu_m['expires_raw'] ) ) : __( 'Cancel this membership? Access ends right away.', 'memzu-membership' ) ); ?>"><?php esc_html_e( 'Cancel', 'memzu-membership' ); ?></button>
								<?php endif; ?>
							</div>
						</article>
					<?php endforeach; ?>
				</div>
			<?php endif; ?>

			<?php
			$memzu_other = array_filter(
				$args['plans'],
				static function ( $p ) use ( $memzu_active ) {
					return ! $memzu_active || $p['id'] !== $memzu_active['plan_id'];
				}
			);
			?>
			<?php if ( $memzu_other ) : ?>
				<h3 class="mz-subhead"><?php echo $memzu_active ? esc_html__( 'Change plan', 'memzu-membership' ) : esc_html__( 'Available plans', 'memzu-membership' ); ?></h3>
				<div class="mz-mini-plans">
					<?php foreach ( $memzu_other as $memzu_p ) : ?>
						<a class="mz-mini-plan" style="--mz-plan:<?php echo esc_attr( $memzu_p['color'] ? $memzu_p['color'] : 'var(--mz-accent)' ); ?>" href="<?php echo esc_url( memzu_page_url( 'checkout', array( 'plan' => $memzu_p['slug'] ) ) ); ?>">
							<strong><?php echo esc_html( $memzu_p['name'] ); ?></strong>
							<span><?php echo esc_html( $memzu_p['price_label'] ); ?></span>
							<?php memzu_the_icon( 'arrow' ); ?>
						</a>
					<?php endforeach; ?>
				</div>
			<?php endif; ?>
		</section>

		<?php /* ---------------- Payments ---------------- */ ?>
		<section class="mz-panel" data-panel="payments"<?php echo 'payments' === $memzu_tab ? '' : ' hidden'; ?>>
			<header class="mz-panel__head">
				<h2><?php esc_html_e( 'Payments', 'memzu-membership' ); ?></h2>
				<p><?php esc_html_e( 'Receipts and invoices for everything you paid.', 'memzu-membership' ); ?></p>
			</header>
			<?php if ( ! $args['payments'] ) : ?>
				<div class="mz-empty-state"><?php memzu_the_icon( 'receipt' ); ?><h3><?php esc_html_e( 'No payments yet', 'memzu-membership' ); ?></h3></div>
			<?php else : ?>
				<div class="mz-table-wrap">
					<table class="mz-table">
						<thead><tr><th><?php esc_html_e( 'Invoice', 'memzu-membership' ); ?></th><th><?php esc_html_e( 'Plan', 'memzu-membership' ); ?></th><th><?php esc_html_e( 'Date', 'memzu-membership' ); ?></th><th><?php esc_html_e( 'Amount', 'memzu-membership' ); ?></th><th><?php esc_html_e( 'Status', 'memzu-membership' ); ?></th><th><span class="screen-reader-text"><?php esc_html_e( 'Actions', 'memzu-membership' ); ?></span></th></tr></thead>
						<tbody>
							<?php $memzu_pst = Memzu_Payments::statuses(); ?>
							<?php foreach ( $args['payments'] as $memzu_pay ) : ?>
								<tr>
									<td><strong><?php echo esc_html( $memzu_pay['invoice'] ); ?></strong></td>
									<td><?php echo esc_html( $memzu_pay['plan'] ? $memzu_pay['plan']['name'] : '—' ); ?></td>
									<td><?php echo esc_html( wp_date( get_option( 'date_format' ), strtotime( $memzu_pay['created_at'] ) ) ); ?></td>
									<td><?php echo esc_html( $memzu_pay['amount_label'] ); ?></td>
									<td><span class="mz-status mz-status--<?php echo esc_attr( $memzu_pay['status'] ); ?>"><?php echo esc_html( isset( $memzu_pst[ $memzu_pay['status'] ] ) ? $memzu_pst[ $memzu_pay['status'] ] : $memzu_pay['status'] ); ?></span></td>
									<td class="mz-table__end"><a class="mz-link" href="<?php echo esc_url( $memzu_pay['invoice_url'] ); ?>" target="_blank" rel="noopener"><?php memzu_the_icon( 'download' ); ?><?php esc_html_e( 'Invoice', 'memzu-membership' ); ?></a></td>
								</tr>
							<?php endforeach; ?>
						</tbody>
					</table>
				</div>
			<?php endif; ?>
		</section>

		<?php /* ---------------- Security ---------------- */ ?>
		<section class="mz-panel" data-panel="security"<?php echo 'security' === $memzu_tab ? '' : ' hidden'; ?>>
			<header class="mz-panel__head">
				<h2><?php esc_html_e( 'Security', 'memzu-membership' ); ?></h2>
				<p><?php echo $memzu_last ? esc_html( sprintf( /* translators: %s: date */ __( 'Last login: %s', 'memzu-membership' ), memzu_date( $memzu_last, get_option( 'date_format' ) . ' ' . get_option( 'time_format' ) ) ) ) : esc_html__( 'Keep your account safe.', 'memzu-membership' ); ?></p>
			</header>
			<form class="mz-form mz-form--plain" data-type="password" novalidate>
				<div class="mz-alert" role="alert" hidden></div>
				<div class="mz-grid">
					<div class="mz-field mz-w-full" data-field="current">
						<label class="mz-label" for="mz_current"><?php esc_html_e( 'Current password', 'memzu-membership' ); ?></label>
						<div class="mz-control"><input type="password" id="mz_current" name="current" autocomplete="current-password" required placeholder=" "><button type="button" class="mz-reveal" aria-label="<?php esc_attr_e( 'Show password', 'memzu-membership' ); ?>"><?php memzu_the_icon( 'eye' ); ?></button></div>
						<p class="mz-error" role="alert" hidden></p>
					</div>
					<div class="mz-field mz-field--user_pass mz-w-half" data-field="pass1">
						<label class="mz-label" for="mz_new1"><?php esc_html_e( 'New password', 'memzu-membership' ); ?></label>
						<div class="mz-control"><input type="password" id="mz_new1" name="pass1" autocomplete="new-password" data-strength="1" required placeholder=" "></div>
						<div class="mz-strength" aria-live="polite"><div class="mz-strength__bars"><i></i><i></i><i></i><i></i></div><span class="mz-strength__label"></span></div>
						<p class="mz-error" role="alert" hidden></p>
					</div>
					<div class="mz-field mz-w-half" data-field="pass2">
						<label class="mz-label" for="mz_new2"><?php esc_html_e( 'Repeat new password', 'memzu-membership' ); ?></label>
						<div class="mz-control"><input type="password" id="mz_new2" name="pass2" autocomplete="new-password" data-confirm="1" required placeholder=" "></div>
						<p class="mz-error" role="alert" hidden></p>
					</div>
				</div>
				<div class="mz-form__actions mz-form__actions--end">
					<button type="submit" class="mz-btn mz-btn--primary mz-submit"><span class="mz-btn__label"><?php esc_html_e( 'Update password', 'memzu-membership' ); ?></span><span class="mz-btn__spinner" aria-hidden="true"></span><span class="mz-btn__check" aria-hidden="true"><svg viewBox="0 0 24 24"><path d="M5 12.5l4.5 4.5L19 7.5"/></svg></span></button>
				</div>
				<input type="hidden" name="action" value="memzu_password">
			</form>
			<?php
			/**
			 * Prints extra settings in the Security tab.
			 *
			 * @param WP_User $user Member.
			 */
			do_action( 'memzu_account_security', $memzu_user );
			?>
			<div class="mz-setting">
				<div>
					<strong><?php esc_html_e( 'Log out everywhere else', 'memzu-membership' ); ?></strong>
					<p><?php esc_html_e( 'Signs you out on every other phone, tablet or computer.', 'memzu-membership' ); ?></p>
				</div>
				<button type="button" class="mz-btn mz-btn--ghost" data-sessions><?php esc_html_e( 'Log out other devices', 'memzu-membership' ); ?></button>
			</div>
		</section>

		<?php /* ---------------- Privacy ---------------- */ ?>
		<section class="mz-panel" data-panel="privacy"<?php echo 'privacy' === $memzu_tab ? '' : ' hidden'; ?>>
			<header class="mz-panel__head">
				<h2><?php esc_html_e( 'Privacy', 'memzu-membership' ); ?></h2>
				<p><?php esc_html_e( 'Your data belongs to you.', 'memzu-membership' ); ?></p>
			</header>
			<div class="mz-setting">
				<div>
					<strong><?php esc_html_e( 'Download my data', 'memzu-membership' ); ?></strong>
					<p><?php esc_html_e( 'Get a copy of your profile, memberships and payments.', 'memzu-membership' ); ?></p>
				</div>
				<button type="button" class="mz-btn mz-btn--ghost" data-privacy="export"><?php memzu_the_icon( 'download' ); ?><?php esc_html_e( 'Request export', 'memzu-membership' ); ?></button>
			</div>
			<?php if ( memzu_get( 'account.allow_delete', true ) && ! current_user_can( 'edit_posts' ) ) : ?>
				<div class="mz-setting mz-setting--danger">
					<div>
						<strong><?php esc_html_e( 'Delete my account', 'memzu-membership' ); ?></strong>
						<p><?php echo 'instant' === memzu_get( 'account.delete_mode', 'request' ) ? esc_html__( 'This removes your account and cancels your memberships immediately. It cannot be undone.', 'memzu-membership' ) : esc_html__( 'We will confirm by email and then remove your account.', 'memzu-membership' ); ?></p>
						<?php if ( 'instant' === memzu_get( 'account.delete_mode', 'request' ) ) : ?>
							<div class="mz-field mz-delete-pass" data-field="password" hidden>
								<label class="mz-label" for="mz_del_pass"><?php esc_html_e( 'Type your password to confirm', 'memzu-membership' ); ?></label>
								<div class="mz-control"><input type="password" id="mz_del_pass" autocomplete="current-password"></div>
								<p class="mz-error" role="alert" hidden></p>
							</div>
						<?php endif; ?>
					</div>
					<button type="button" class="mz-btn mz-btn--ghost mz-btn--danger" data-privacy="delete" data-mode="<?php echo esc_attr( memzu_get( 'account.delete_mode', 'request' ) ); ?>" data-confirm="<?php esc_attr_e( 'Are you sure you want to delete your account?', 'memzu-membership' ); ?>"><?php memzu_the_icon( 'trash' ); ?><?php esc_html_e( 'Delete account', 'memzu-membership' ); ?></button>
				</div>
			<?php endif; ?>
		</section>
	</div>
	<div class="mz-toast" role="status" aria-live="polite" hidden></div>
</div>
