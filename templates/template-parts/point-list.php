<?php
/**
 * Point list: [acorn_point_list] / WPBakery "Point List".
 *
 * $args['intro']    lead-in above the list ('' = none)
 * $args['points']   list of [ 'lead' => bold opening words or '', 'text' => the rest ]
 * $args['columns']  1-4, on desktop
 * $args['el_class'] extra classes
 *
 * Theme override: acorn-site-customizations/template-parts/point-list.php
 *
 * @package acorn-site-customizations
 */
if ( ! defined( 'ABSPATH' ) ) {
	exit; // if accessed directly
}

$acorn_points = $args['points'] ?? [];
if ( ! $acorn_points ) {
	return;
}
$acorn_classes = trim( 'acorn-points ' . ( $args['el_class'] ?? '' ) );
?>
<div class="<?php echo esc_attr( $acorn_classes ); ?>" style="--acorn-points-columns: <?php echo (int) ( $args['columns'] ?? 3 ); ?>">
	<?php if ( ! empty( $args['intro'] ) ) : ?>
		<h3 class="acorn-points__intro"><?php echo esc_html( $args['intro'] ); ?></h3>
	<?php endif; ?>
	<ul class="acorn-points__list">
		<?php foreach ( $acorn_points as $acorn_point ) : ?>
			<li class="acorn-points__item"><?php if ( '' !== $acorn_point['lead'] ) : ?><strong><?php echo esc_html( $acorn_point['lead'] ); ?></strong> <?php endif; ?><?php echo esc_html( $acorn_point['text'] ); ?></li>
		<?php endforeach; ?>
	</ul>
</div>
