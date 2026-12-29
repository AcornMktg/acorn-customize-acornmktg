<?php
/**
 * Work mosaic: [acorn_work_mosaic] / WPBakery "Work Mosaic".
 *
 * $args['rows']     tiles split into rows: list of lists of [ image, client, caption, link ]
 * $args['height']   mosaic height in px (desktop)
 * $args['el_class'] extra classes
 *
 * Two flex rows; the hovered (or keyboard-focused) tile and its row grow, the others shrink
 * (landing.css). Each tile shows the client name; the caption appears when the tile opens up.
 *
 * Theme override: acorn-site-customizations/template-parts/work-mosaic.php
 *
 * @package acorn-site-customizations
 */
if ( ! defined( 'ABSPATH' ) ) {
	exit; // if accessed directly
}

$acorn_rows = $args['rows'] ?? [];
if ( ! $acorn_rows ) {
	return;
}
$acorn_classes = trim( 'acorn-mosaic ' . ( $args['el_class'] ?? '' ) );
?>
<div class="<?php echo esc_attr( $acorn_classes ); ?>" style="--acorn-mosaic-height: <?php echo (int) ( $args['height'] ?? 460 ); ?>px">
	<?php foreach ( $acorn_rows as $acorn_row ) : ?>
		<div class="acorn-mosaic__row">
			<?php foreach ( $acorn_row as $acorn_tile ) :
				$acorn_tag   = $acorn_tile['link'] ? 'a' : 'div';
				$acorn_label = trim( $acorn_tile['client'] . ( $acorn_tile['caption'] ? ' – ' . $acorn_tile['caption'] : '' ) );
				?>
				<<?php echo $acorn_tag; // phpcs:ignore WordPress.Security.EscapeOutput -- 'a' or 'div' ?> class="acorn-mosaic__tile"<?php if ( $acorn_tile['link'] ) : ?> href="<?php echo esc_url( $acorn_tile['link'] ); ?>"<?php endif; ?>>
					<?php
					echo wp_get_attachment_image( $acorn_tile['image'], 'large', false, [
						'class'   => 'acorn-mosaic__img',
						'alt'     => get_post_meta( $acorn_tile['image'], '_wp_attachment_image_alt', true ) ?: $acorn_label,
						'loading' => 'eager',
						'sizes'   => '(max-width: 999px) 100vw, 40vw',
					] );
					?>
					<?php if ( $acorn_tile['client'] || $acorn_tile['caption'] ) : ?>
						<span class="acorn-mosaic__label">
							<?php if ( $acorn_tile['client'] ) : ?><span class="acorn-mosaic__client"><?php echo esc_html( $acorn_tile['client'] ); ?></span><?php endif; ?>
							<?php if ( $acorn_tile['caption'] ) : ?><span class="acorn-mosaic__caption"><?php echo esc_html( $acorn_tile['caption'] ); ?></span><?php endif; ?>
						</span>
					<?php endif; ?>
				</<?php echo $acorn_tag; // phpcs:ignore WordPress.Security.EscapeOutput ?>>
			<?php endforeach; ?>
		</div>
	<?php endforeach; ?>
</div>
