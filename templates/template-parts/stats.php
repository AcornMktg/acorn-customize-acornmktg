<?php
/**
 * Stats row: [acorn_stats] / WPBakery "Stats Row".
 *
 * $args['stats']    list of [ value, label, color ] (color: accent | extra-color-2 | extra-color-3)
 * $args['el_class'] extra classes from the element
 *
 * Theme override: acorn-site-customizations/template-parts/stats.php
 *
 * @package acorn-site-customizations
 */
if ( ! defined( 'ABSPATH' ) ) {
	exit; // if accessed directly
}

$acorn_stats = $args['stats'] ?? [];
if ( ! $acorn_stats ) {
	return;
}
$acorn_classes = trim( 'acorn-stats ' . ( $args['el_class'] ?? '' ) );
?>
<dl class="<?php echo esc_attr( $acorn_classes ); ?>" style="--acorn-stats-count: <?php echo (int) count( $acorn_stats ); ?>">
	<?php foreach ( $acorn_stats as $acorn_stat ) : ?>
		<div class="acorn-stat">
			<dt class="acorn-stat__label"><?php echo esc_html( $acorn_stat['label'] ); ?></dt>
			<dd class="acorn-stat__value acorn-stat__value--<?php echo esc_attr( $acorn_stat['color'] ); ?>"><?php echo esc_html( $acorn_stat['value'] ); ?></dd>
		</div>
	<?php endforeach; ?>
</dl>
