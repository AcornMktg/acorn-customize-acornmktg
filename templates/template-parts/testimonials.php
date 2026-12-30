<?php
/**
 * Industry testimonials: [acorn_testimonials] / WPBakery "Industry Testimonials".
 * Theme override: acorn-site-customizations/template-parts/testimonials.php
 *
 * All panels share one grid cell, so the section doesn't change height between tabs. The first is
 * visible without JavaScript; assets/testimonials.js handles the tabs.
 *
 * @var array $args eyebrow, heading, items (name, role, company, quote, link, photo html, thumb html), el_class.
 *
 * @package acorn-site-customizations
 */
defined( 'ABSPATH' ) || exit;

$items = $args['items'] ?? [];
if ( ! $items ) {
	return;
}
$tabs  = count( $items ) > 1;
$uid   = wp_unique_id( 'acorn-testimonials-' );
$class = trim( 'acorn-testimonials ' . ( $args['el_class'] ?? '' ) );
$mark  = '<svg class="acorn-testimonials__mark" viewBox="0 0 48 40" aria-hidden="true" focusable="false"><path fill="currentColor" d="M20 0C8 3 0 12 0 26v14h20V21H10c0-7 4-11 10-13V0Zm28 0C36 3 28 12 28 26v14h20V21H38c0-7 4-11 10-13V0Z"/></svg>';
?>
<section class="<?php echo esc_attr( $class ); ?>"<?php echo $tabs ? ' data-acorn-testimonials' : ''; ?>>
	<?php if ( $args['eyebrow'] !== '' ) : ?>
		<p class="acorn-testimonials__eyebrow"><?php echo esc_html( $args['eyebrow'] ); ?></p>
	<?php endif; ?>
	<?php if ( $args['heading'] !== '' ) : ?>
		<h2 class="acorn-testimonials__heading"><?php echo esc_html( $args['heading'] ); ?></h2>
	<?php endif; ?>

	<?php if ( $tabs ) : ?>
		<div class="acorn-testimonials__tabs" role="tablist" aria-label="<?php esc_attr_e( 'Choose a testimonial', 'acorn-site-customizations' ); ?>">
			<?php foreach ( $items as $i => $item ) : ?>
				<button type="button" role="tab" class="acorn-testimonials__tab" id="<?php echo esc_attr( "$uid-tab-$i" ); ?>" aria-controls="<?php echo esc_attr( "$uid-panel-$i" ); ?>" aria-selected="<?php echo $i === 0 ? 'true' : 'false'; ?>"<?php echo $i === 0 ? '' : ' tabindex="-1"'; ?>>
					<?php echo $item['thumb']; // phpcs:ignore WordPress.Security.EscapeOutput -- core image markup ?>
					<span><?php echo esc_html( $item['company'] !== '' ? $item['company'] : $item['name'] ); ?></span>
				</button>
			<?php endforeach; ?>
		</div>
	<?php endif; ?>

	<div class="acorn-testimonials__panels">
		<?php foreach ( $items as $i => $item ) : ?>
			<?php $detail = implode( ', ', array_filter( [ $item['role'], $item['company'] ], 'strlen' ) ); ?>
			<div class="acorn-testimonials__panel<?php echo $i === 0 ? ' is-active' : ''; ?>"<?php if ( $tabs ) : ?> role="tabpanel" id="<?php echo esc_attr( "$uid-panel-$i" ); ?>" aria-labelledby="<?php echo esc_attr( "$uid-tab-$i" ); ?>"<?php endif; ?>>
				<figure class="acorn-testimonials__figure<?php echo $item['photo'] ? ' has-photo' : ''; ?>">
					<div class="acorn-testimonials__quote">
						<?php echo $mark; // phpcs:ignore WordPress.Security.EscapeOutput -- static svg ?>
						<blockquote><p><?php echo nl2br( esc_html( $item['quote'] ) ); ?></p></blockquote>
						<?php if ( $item['link'] !== '' ) : ?>
							<a class="acorn-testimonials__link" href="<?php echo esc_url( $item['link'] ); ?>"><?php esc_html_e( 'See the work', 'acorn-site-customizations' ); ?><span class="screen-reader-text"> <?php echo esc_html( sprintf( __( 'for %s', 'acorn-site-customizations' ), $item['company'] !== '' ? $item['company'] : $item['name'] ) ); ?></span></a>
						<?php endif; ?>
					</div>
					<figcaption class="acorn-testimonials__person">
						<?php echo $item['photo']; // phpcs:ignore WordPress.Security.EscapeOutput -- core image markup ?>
						<span class="acorn-testimonials__card">
							<span class="acorn-testimonials__name"><?php echo esc_html( $item['name'] ); ?></span>
							<?php if ( $detail !== '' ) : ?>
								<span class="acorn-testimonials__detail"><?php echo esc_html( $detail ); ?></span>
							<?php endif; ?>
						</span>
					</figcaption>
				</figure>
			</div>
		<?php endforeach; ?>
	</div>
</section>
