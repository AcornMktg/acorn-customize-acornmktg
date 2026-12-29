<?php
/**
 * Benefits stripe: [acorn_benefits] / WPBakery "Benefits".
 *
 * $args['eyebrow']  small label above the items ('' = none)
 * $args['items']    list of [ title, text, color ] (color: accent | extra-color-2 | extra-color-3)
 * $args['el_class'] extra classes
 *
 * Light grey rule on top, then the items in a row, numbered 01, 02, 03 in their colors.
 *
 * Theme override: acorn-site-customizations/template-parts/benefits.php
 *
 * @package acorn-site-customizations
 */
if ( ! defined( 'ABSPATH' ) ) {
	exit; // if accessed directly
}

$acorn_items = $args['items'] ?? [];
if ( ! $acorn_items ) {
	return;
}
$acorn_classes = trim( 'acorn-benefits ' . ( $args['el_class'] ?? '' ) );
?>
<section class="<?php echo esc_attr( $acorn_classes ); ?>" style="--acorn-benefits-count: <?php echo (int) count( $acorn_items ); ?>">
	<?php if ( ! empty( $args['eyebrow'] ) ) : ?>
		<p class="acorn-eyebrow acorn-benefits__eyebrow"><?php echo esc_html( $args['eyebrow'] ); ?></p>
	<?php endif; ?>
	<ol class="acorn-benefits__list">
		<?php foreach ( $acorn_items as $acorn_i => $acorn_item ) : ?>
			<li class="acorn-benefit acorn-benefit--<?php echo esc_attr( $acorn_item['color'] ); ?>">
				<span class="acorn-benefit__number" aria-hidden="true"><?php echo esc_html( sprintf( '%02d', $acorn_i + 1 ) ); ?></span>
				<?php if ( $acorn_item['title'] ) : ?>
					<h3 class="acorn-benefit__title"><?php echo esc_html( $acorn_item['title'] ); ?></h3>
				<?php endif; ?>
				<?php if ( $acorn_item['text'] ) : ?>
					<p class="acorn-benefit__text"><?php echo esc_html( $acorn_item['text'] ); ?></p>
				<?php endif; ?>
			</li>
		<?php endforeach; ?>
	</ol>
</section>
