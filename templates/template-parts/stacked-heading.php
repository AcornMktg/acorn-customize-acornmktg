<?php
/**
 * Stacked heading: [acorn_stacked_heading] / WPBakery "Stacked Heading".
 *
 * $args['lines']    list of strings, one per row
 * $args['tag']      h1 | h2 | h3 | p | div
 * $args['color']    extra-color-1 | accent | extra-color-2 | white
 * $args['crop']     0-60: % of the capital height cut off the first line's top and the last line's bottom
 * $args['el_class'] extra classes
 *
 * Screen readers get the words as one phrase; the stacked rows are visual only.
 * The wrapper clips the cropped parts, so the row needs no "Overflow: hidden" (which in
 * Salient would also clip a full-width background), only 0 top/bottom padding.
 *
 * Theme override: acorn-site-customizations/template-parts/stacked-heading.php
 *
 * @package acorn-site-customizations
 */
if ( ! defined( 'ABSPATH' ) ) {
	exit; // if accessed directly
}

$acorn_lines = $args['lines'] ?? [];
if ( ! $acorn_lines ) {
	return;
}
$acorn_tag     = $args['tag'] ?? 'h2';
$acorn_classes = trim( 'acorn-stacked-heading acorn-stacked-heading--' . ( $args['color'] ?? 'extra-color-1' ) . ' ' . ( $args['el_class'] ?? '' ) );
?>
<div class="acorn-stacked-heading-crop">
<<?php echo tag_escape( $acorn_tag ); ?> class="<?php echo esc_attr( $acorn_classes ); ?>" style="--acorn-crop: <?php echo (int) ( $args['crop'] ?? 30 ) / 100; ?>" aria-label="<?php echo esc_attr( implode( ' ', $acorn_lines ) ); ?>">
	<?php foreach ( $acorn_lines as $acorn_line ) : ?>
		<span class="acorn-stacked-heading__line" aria-hidden="true"><?php echo esc_html( $acorn_line ); ?></span>
	<?php endforeach; ?>
</<?php echo tag_escape( $acorn_tag ); ?>>
</div>
