<?php
/**
 * Full page: the theme's own header and footer stay untouched; everything between them
 * is a full-width section designed in the Memzu builder.
 *
 * @package Memzu
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

$memzu_style = Memzu_Frontend::full_page_style();

/**
 * Prints the page content inside Memzu's full-width section.
 *
 * @param array $style Form style.
 */
$memzu_section = static function ( $style ) {
	echo Memzu_Frontend::full_page_open( $style ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Escaped inside.
	while ( have_posts() ) {
		the_post();
		the_content();
	}
	echo Memzu_Frontend::full_page_close(); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Static markup.
};

if ( function_exists( 'wp_is_block_theme' ) && wp_is_block_theme() ) :
	// Block theme: same skeleton as core's template canvas, with the theme's header and footer parts.
	// Rendered before wp_head() so the blocks' styles are printed in the head, as core does.
	ob_start();
	block_template_part( 'header' );
	$memzu_header = ob_get_clean();
	ob_start();
	$memzu_section( $memzu_style );
	$memzu_main = ob_get_clean();
	ob_start();
	block_template_part( 'footer' );
	$memzu_footer = ob_get_clean();
	?><!doctype html>
<html <?php language_attributes(); ?>>
<head>
	<meta charset="<?php bloginfo( 'charset' ); ?>">
	<?php wp_head(); ?>
</head>
<body <?php body_class( 'memzu-fullpage-body' ); ?>>
<?php wp_body_open(); ?>
<div class="wp-site-blocks">
	<?php
	echo $memzu_header; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Theme template part, rendered by core.
	echo $memzu_main; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Escaped while rendering.
	echo $memzu_footer; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Theme template part, rendered by core.
	?>
</div>
<?php wp_footer(); ?>
</body>
</html>
	<?php
else :
	// Classic theme: its own header.php and footer.php.
	get_header();
	$memzu_section( $memzu_style );
	get_footer();
endif;
