<?php
/**
 * Printable invoice (standalone page).
 *
 * @package Memzu
 * @var array $args { payment }
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}
$memzu_p      = $args['payment'];
$memzu_user   = $memzu_p['user'] ? get_userdata( $memzu_p['user']['id'] ) : null;
$memzu_status = Memzu_Payments::statuses();
$memzu_logo   = memzu_get( 'emails.logo' );
$memzu_brand  = sanitize_hex_color( memzu_get( 'general.brand_color', '#4f46e5' ) );
wp_register_style( 'memzu-invoice', MEMZU_URL . 'resources/css/invoice.css', array(), MEMZU_VERSION );
wp_add_inline_style( 'memzu-invoice', ':root{--brand:' . ( $memzu_brand ? $memzu_brand : '#4f46e5' ) . ';}' );
wp_register_script( 'memzu-invoice', false, array(), MEMZU_VERSION, true );
wp_add_inline_script( 'memzu-invoice', 'document.querySelector(".bar button").addEventListener("click",function(){window.print();});' );
?><!doctype html>
<html <?php language_attributes(); ?>>
<head>
	<meta charset="<?php bloginfo( 'charset' ); ?>">
	<meta name="viewport" content="width=device-width, initial-scale=1">
	<meta name="robots" content="noindex">
	<title><?php echo esc_html( sprintf( /* translators: %s: invoice number */ __( 'Invoice %s', 'memzu-membership' ), $memzu_p['invoice'] ) ); ?></title>
	<?php wp_print_styles( 'memzu-invoice' ); ?>
</head>
<body>
	<div class="bar"><button type="button"><?php esc_html_e( 'Print or save as PDF', 'memzu-membership' ); ?></button></div>
	<main class="sheet">
		<header class="top">
			<div>
				<?php if ( $memzu_logo ) : ?>
					<img src="<?php echo esc_url( $memzu_logo ); ?>" alt="" class="logo">
				<?php else : ?>
					<strong class="site"><?php echo esc_html( memzu_get( 'payments.company_name' ) ? memzu_get( 'payments.company_name' ) : get_bloginfo( 'name' ) ); ?></strong>
				<?php endif; ?>
				<div class="muted"><?php echo wp_kses_post( wpautop( (string) memzu_get( 'payments.company_details' ) ) ); ?></div>
			</div>
			<div class="right">
				<h1><?php esc_html_e( 'Invoice', 'memzu-membership' ); ?></h1>
				<p class="num"><?php echo esc_html( $memzu_p['invoice'] ); ?></p>
				<span class="pill pill--<?php echo esc_attr( $memzu_p['status'] ); ?>"><?php echo esc_html( isset( $memzu_status[ $memzu_p['status'] ] ) ? $memzu_status[ $memzu_p['status'] ] : $memzu_p['status'] ); ?></span>
			</div>
		</header>
		<section class="meta">
			<div>
				<h4><?php esc_html_e( 'Billed to', 'memzu-membership' ); ?></h4>
				<p><?php echo esc_html( $memzu_user ? $memzu_user->display_name : '' ); ?><br><?php echo esc_html( $memzu_user ? $memzu_user->user_email : '' ); ?></p>
			</div>
			<div>
				<h4><?php esc_html_e( 'Date', 'memzu-membership' ); ?></h4>
				<p><?php echo esc_html( wp_date( get_option( 'date_format' ), strtotime( $memzu_p['paid_at'] ? $memzu_p['paid_at'] : $memzu_p['created_at'] ) ) ); ?></p>
			</div>
			<div>
				<h4><?php esc_html_e( 'Payment method', 'memzu-membership' ); ?></h4>
				<p><?php echo esc_html( $memzu_p['gateway_label'] ); ?></p>
			</div>
		</section>
		<table>
			<thead><tr><th><?php esc_html_e( 'Description', 'memzu-membership' ); ?></th><th class="r"><?php esc_html_e( 'Amount', 'memzu-membership' ); ?></th></tr></thead>
			<tbody>
				<tr><td><?php echo esc_html( ( $memzu_p['plan'] ? $memzu_p['plan']['name'] : __( 'Membership', 'memzu-membership' ) ) . ( 'renewal' === $memzu_p['kind'] ? ' — ' . __( 'renewal', 'memzu-membership' ) : '' ) ); ?></td><td class="r"><?php echo esc_html( memzu_price( $memzu_p['subtotal'], $memzu_p['currency'] ) ); ?></td></tr>
				<?php foreach ( (array) $memzu_p['rows'] as $memzu_row ) : ?>
					<tr><td><?php echo esc_html( $memzu_row[0] ); ?></td><td class="r"><?php echo esc_html( $memzu_row[1] ); ?></td></tr>
				<?php endforeach; ?>
			</tbody>
			<tfoot><tr><td><?php esc_html_e( 'Total', 'memzu-membership' ); ?></td><td class="r"><?php echo esc_html( $memzu_p['amount_label'] ); ?></td></tr></tfoot>
		</table>
		<?php if ( $memzu_p['txn'] && 'completed' === $memzu_p['status'] ) : ?>
			<p class="muted small"><?php echo esc_html( sprintf( /* translators: %s: transaction id */ __( 'Transaction: %s', 'memzu-membership' ), $memzu_p['txn'] ) ); ?></p>
		<?php endif; ?>
		<footer class="muted small"><?php esc_html_e( 'Thank you for being a member.', 'memzu-membership' ); ?></footer>
	</main>
	<?php wp_print_scripts( 'memzu-invoice' ); ?>
</body>
</html>
