<?php
/**
 * Project Spotlight CTA: [acorn_spotlight_cta].
 * Theme override: acorn-site-customizations/template-parts/spotlight-cta.php
 *
 * @var array $args eyebrow, heading, button, url, tiles (image html, title), el_class.
 */
defined( 'ABSPATH' ) || exit;

$tiles = $args['tiles'] ?? [];
$class = trim( 'acorn-spotlight-cta ' . ( $tiles ? '' : 'acorn-spotlight-cta--no-tiles ' ) . ( $args['el_class'] ?? '' ) );
?>
<section class="<?php echo esc_attr( $class ); ?>">
	<svg class="acorn-spotlight-cta__acorn" viewBox="0 0 578 720" aria-hidden="true" focusable="false"><path fill="currentColor" d="M489.4,272.7c-.9.4-1.9.8-2.8,1.2-23.2,10.3-50.3,7.3-70.1-8.5-18.2-14.5-32.7-33.9-41.7-56.2-44.8-111.5-60.4-145.3-90.9-128.6-13.7,7.5,17.2,63.4.6,54.4-16.6-9-35.3-50.9-58.8-83.5-23.5-32.6-43.9-35-41.5-19.3,2.4,15.7,18.2,66.2,18.2,66.2,0,0-27.7-38.3-49.9-58.3-22.1-20.1-81-53.8-69.6-5.3,11.4,48.5,50.4,85.7,50.4,85.7,0,0-93.3-3.4-47,45.2,46.3,48.6,110.2,44.4,108,54.9-2.2,10.5-64.7,22.3-36.9,41.8,27.8,19.4,79.9-3.4,96.1-4.1,16.2-.7,47.1,3,47.9,21.2.4,8.9-45.8,6.4-19.7,22.1,26.2,15.8,118.6-7.3,118.6-7.3-28.2-14.2-55.6-23.2-107-64.3-43.9-35.1-89.2-60-101.9-65.3-1.8-.8-2.8-2.9-2.1-4.7.7-1.6,2.5-2.5,4.2-2,35.8,9.5,89.4,41.7,138,77.3,32,23.4,80.5,51.9,112.4,60.2-28,16.1-59.4,38.4-87.7,67.8-9.1-7.6-17.8-14.5-21.8-17.2-29.6-19.9-61.1-36.1-96.3-43.8-27.9-6.1-55.4-5.3-81.2,8.3-31.3,16.6-41.3,59.9-37.1,66.4,22.5-3.4,43.1,4.5,63.5,12,54,19.8,86.9,49.1,128.8,88.5,13.8,13,34.5,39.3,50,62.2-8.2-10.8-17.3-20.8-27.1-30.2-51.8-49.8-112.8-83.2-182.4-100.9-10.2-2.6-20.5-4.9-31.2-3.3-6.6,1-11.8,4-15.5,9.5-8,11.8-12.6,25.1-16,38.7-12,48.1-12.7,96.3,1.2,144.1,4.6,15.8,11.4,31.2,18.6,46.1,7.8,16.2,11.3,32.4,5.9,50.2,7.8-2.6,15.1-5.3,22.5-7.3,9.1-2.5,18.2-.5,27.2.9,43.6,7.1,85.3.6,125.6-16.9,30.2-13.2,56.6-31.5,78.9-55.9,2.2-2.4,4.1-5,6.1-7.4,7.5-8.7,10.1-17.8,8.4-27.4,20.4-.4,56.2-12.6,70.1-44.4,8.3-19.2-8-50.4-19.5-73.7-13.2-26.8-30.4-50.7-50.3-72.9-2.1-2.4-6.3-6.3-11.4-10.8,25.5-21.4,69.8-48.1,138-56.2,6.3-.7,12-4.6,14.8-10.3.1-.2.2-.4.3-.7,11.3-23.9-13.2-48.9-37.4-38.3Z"/></svg>
	<div class="acorn-spotlight-cta__copy">
		<?php if ( ! empty( $args['eyebrow'] ) ) : ?>
			<p class="acorn-spotlight-cta__eyebrow"><?php echo esc_html( $args['eyebrow'] ); ?></p>
		<?php endif; ?>
		<h2 class="acorn-spotlight-cta__heading"><?php echo esc_html( $args['heading'] ); ?></h2>
		<a class="acorn-spotlight-cta__button" href="<?php echo esc_url( $args['url'] ); ?>">
			<?php echo esc_html( $args['button'] ); ?>
			<svg width="16" height="16" viewBox="0 0 16 16" fill="none" stroke="currentColor" stroke-width="1.8" aria-hidden="true"><path d="M3 8h10M9 4l4 4-4 4"/></svg>
		</a>
	</div>
	<?php if ( $tiles ) : ?>
		<ul class="acorn-spotlight-cta__tiles acorn-spotlight-cta__tiles--<?php echo (int) count( $tiles ); ?>">
			<?php foreach ( $tiles as $tile ) : ?>
				<li class="acorn-spotlight-cta__tile">
					<?php echo $tile['image']; // phpcs:ignore WordPress.Security.EscapeOutput -- core image markup ?>
					<p class="acorn-spotlight-cta__title"><?php echo esc_html( $tile['title'] ); ?></p>
				</li>
			<?php endforeach; ?>
		</ul>
	<?php endif; ?>
</section>
