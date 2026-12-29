<?php
/**
 * Salient's header.php without the site's navigation. Acorn_Templates loads it when a page's header is replaced.
 *
 * Follows Salient's own "No Header" page template: same <head>, body hooks and wrappers,
 * with an empty, hidden #header-outer (Salient's scripts expect it). $args['print_header'] prints the page's own header.
 *
 * @package acorn-site-customizations
 */
if ( ! defined( 'ABSPATH' ) ) {
	exit; // if accessed directly
}
?><!doctype html>
<html <?php language_attributes(); ?> class="no-js">
<head>
	<meta charset="<?php bloginfo( 'charset' ); ?>">
	<?php
	$nectar_options = function_exists( 'get_nectar_theme_options' ) ? get_nectar_theme_options() : [];

	if ( function_exists( 'nectar_meta_viewport' ) ) {
		nectar_meta_viewport();
	} else {
		echo '<meta name="viewport" content="width=device-width, initial-scale=1" />';
	}

	// Shortcut icon fallback (as in Salient's header.php).
	if ( ! empty( $nectar_options['favicon']['url'] ) && function_exists( 'nectar_options_img' ) ) {
		echo '<link rel="shortcut icon" href="' . esc_url( nectar_options_img( $nectar_options['favicon'] ) ) . '" />';
	}

	wp_head();
	?>
	<style>body.acorn-no-site-header #header-outer { display: none; }</style>
</head>
<?php
$nectar_header_options = function_exists( 'nectar_get_header_variables' ) ? nectar_get_header_variables() : [];
?>
<body <?php body_class( 'acorn-no-site-header' ); ?> <?php if ( function_exists( 'nectar_body_attributes' ) ) { nectar_body_attributes(); } ?>>
	<?php
	if ( function_exists( 'nectar_hook_after_body_open' ) ) {
		nectar_hook_after_body_open();
	}
	if ( function_exists( 'nectar_hook_before_header_nav' ) ) {
		nectar_hook_before_header_nav();
	}

	// Boxed theme option opening div (closed by Salient's footer.php).
	if ( ! empty( $nectar_header_options['n_boxed_style'] ) ) {
		echo '<div id="boxed">';
	}
	?>
	<div id="header-outer" aria-hidden="true" <?php if ( function_exists( 'nectar_header_nav_attributes' ) ) { nectar_header_nav_attributes(); } ?>>
		<header id="top"><div class="span_3"></div><div class="span_9"></div></header>
	</div>
	<?php get_template_part( 'includes/partials/footer/body-border' ); ?>
	<div id="ajax-content-wrap">
	<?php
	$args['print_header']();

	if ( function_exists( 'nectar_hook_after_outer_wrap_open' ) ) {
		nectar_hook_after_outer_wrap_open();
	}
