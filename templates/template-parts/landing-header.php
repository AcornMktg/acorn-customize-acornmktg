<?php
/**
 * Landing page header: Salient's header.php without the top navigation.
 *
 * Follows Salient's own "No Header" page template: same <head>, body hooks and wrappers,
 * with an empty, hidden #header-outer (Salient's scripts expect it). The header spacer,
 * secondary nav, search and menu are skipped. In their place is a small branded bar
 * (.acorn-landing-header) with a single link back to the main site.
 *
 * Theme override: acorn-site-customizations/template-parts/landing-header.php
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
</head>
<?php
$nectar_header_options = function_exists( 'nectar_get_header_variables' ) ? nectar_get_header_variables() : [];
?>
<body <?php body_class( 'acorn-landing-no-nav' ); ?> <?php if ( function_exists( 'nectar_body_attributes' ) ) { nectar_body_attributes(); } ?>>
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
	$acorn_icon_file = dirname( ACORN_LANDER_FILE ) . '/assets/acorn-icon.svg';
	$acorn_icon      = is_readable( $acorn_icon_file ) ? file_get_contents( $acorn_icon_file ) : ''; // phpcs:ignore WordPress.WP.AlternativeFunctions
	$acorn_icon      = str_replace( [ 'fill="black"', '<svg ' ], [ 'fill="currentColor"', '<svg aria-hidden="true" focusable="false" ' ], $acorn_icon );
	?>
	<header class="acorn-landing-header" role="banner">
		<div class="container acorn-landing-header__inner">
			<div class="acorn-landing-header__brand">
				<span class="acorn-landing-header__icon"><?php echo $acorn_icon; // phpcs:ignore WordPress.Security.EscapeOutput -- plugin's own static SVG. ?></span>
				<span class="acorn-landing-header__text">
					<span class="acorn-landing-header__name"><?php esc_html_e( 'Acorn Marketing', 'acorn-site-customizations' ); ?></span>
					<span class="acorn-landing-header__place"><?php esc_html_e( 'Grand Haven, Michigan', 'acorn-site-customizations' ); ?></span>
				</span>
			</div>
			<a class="acorn-landing-header__back" href="<?php echo esc_url( home_url( '/' ) ); ?>" target="_blank" rel="noopener">
				<svg aria-hidden="true" focusable="false" viewBox="0 0 20 20" width="16" height="16"><path d="M16 10H4m0 0 5-5m-5 5 5 5" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"/></svg>
				<span><?php esc_html_e( 'Main website', 'acorn-site-customizations' ); ?></span>
				<span class="screen-reader-text"><?php esc_html_e( '(opens in a new tab)', 'acorn-site-customizations' ); ?></span>
			</a>
		</div>
	</header>
	<?php
	if ( function_exists( 'nectar_hook_after_outer_wrap_open' ) ) {
		nectar_hook_after_outer_wrap_open();
	}
