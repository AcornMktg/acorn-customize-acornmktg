<?php
/**
 * Brand rotator: [acorn_brand_rotator] / WPBakery "Brand Rotator".
 *
 * $args['brands']   list of [ image (attachment id), name (alt text fallback) ]
 * $args['interval'] seconds per brand
 * $args['max_width'] max logo width in px
 * $args['el_class'] extra classes
 *
 * Images only. The first is visible without JavaScript; assets/rotator.js moves .is-active along.
 *
 * Theme override: acorn-site-customizations/template-parts/brand-rotator.php
 *
 * @package acorn-site-customizations
 */
if ( ! defined( 'ABSPATH' ) ) {
	exit; // if accessed directly
}

$acorn_brands = $args['brands'] ?? [];
if ( ! $acorn_brands ) {
	return;
}
$acorn_classes = trim( 'acorn-brand-rotator ' . ( $args['el_class'] ?? '' ) );
?>
<div class="<?php echo esc_attr( $acorn_classes ); ?>" style="--acorn-brand-max-width: <?php echo esc_attr( (string) (int) ( $args['max_width'] ?? 400 ) ); ?>px" data-acorn-rotator data-interval="<?php echo esc_attr( (string) ( $args['interval'] ?? 5 ) ); ?>">
	<div class="acorn-brand-rotator__images">
		<?php foreach ( $acorn_brands as $acorn_i => $acorn_brand ) : ?>
			<figure data-acorn-rotator-item class="acorn-brand-rotator__image<?php echo $acorn_i === 0 ? ' is-active' : ''; ?>"<?php echo $acorn_i === 0 ? '' : ' aria-hidden="true"'; ?>>
				<?php
				echo wp_get_attachment_image( $acorn_brand['image'], 'large', false, [
					'alt'     => get_post_meta( $acorn_brand['image'], '_wp_attachment_image_alt', true ) ?: $acorn_brand['name'],
					'loading' => $acorn_i === 0 ? 'eager' : 'lazy',
				] );
				?>
			</figure>
		<?php endforeach; ?>
	</div>
</div>
