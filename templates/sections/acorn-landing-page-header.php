<?php
/**
 * Industry Pages header: brand and a single link back to the main site, no navigation.
 * A Global Section named acorn-landing-page-header replaces it.
 *
 * @package acorn-site-customizations
 */
if ( ! defined( 'ABSPATH' ) ) {
	exit; // if accessed directly
}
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
