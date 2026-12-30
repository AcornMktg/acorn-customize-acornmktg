<?php
/**
 * Industry testimonials: [acorn_testimonials] / WPBakery "Industry Testimonials".
 * Theme override: acorn-site-customizations/template-parts/testimonials.php
 *
 * With two or more testimonials it's a slider that rotates by itself, with dots over the photo (on
 * phones, at the top of the quote). All slides share one grid cell, so the height doesn't change between
 * them. Without JavaScript the first one shows and the dots stay hidden (assets/testimonials.js).
 *
 * @var array $args eyebrow, heading, items (name, role, company, quote, link, photo html), seconds, el_class.
 *
 * @package acorn-site-customizations
 */
defined( 'ABSPATH' ) || exit;

$items = $args['items'] ?? [];
if ( ! $items ) {
	return;
}
$slider = count( $items ) > 1;
$class = trim( 'acorn-testimonials ' . ( $args['el_class'] ?? '' ) );
$mark  = '<svg class="acorn-testimonials__mark" viewBox="0 0 48 40" aria-hidden="true" focusable="false"><path fill="currentColor" d="M20 0C8 3 0 12 0 26v14h20V21H10c0-7 4-11 10-13V0Zm28 0C36 3 28 12 28 26v14h20V21H38c0-7 4-11 10-13V0Z"/></svg>';
?>
<section class="<?php echo esc_attr( $class ); ?>"<?php if ( $slider ) : ?> data-acorn-testimonials="<?php echo (int) ( $args['seconds'] ?? 4 ); ?>"<?php endif; ?>>
	<?php if ( $args['eyebrow'] !== '' ) : ?>
		<p class="acorn-testimonials__eyebrow"><?php echo esc_html( $args['eyebrow'] ); ?></p>
	<?php endif; ?>
	<?php if ( $args['heading'] !== '' ) : ?>
		<h2 class="acorn-testimonials__heading"><?php echo esc_html( $args['heading'] ); ?></h2>
	<?php endif; ?>

	<div class="acorn-testimonials__panels">
		<?php foreach ( $items as $i => $item ) : ?>
			<?php $detail = implode( ', ', array_filter( [ $item['role'], $item['company'] ], 'strlen' ) ); ?>
			<div class="acorn-testimonials__panel<?php echo $i === 0 ? ' is-active' : ''; ?>">
				<div class="acorn-testimonials__figure<?php echo $item['photo'] ? ' has-photo' : ''; ?>">
					<?php if ( $item['photo'] ) : ?>
						<div class="acorn-testimonials__photo"><?php echo $item['photo']; // phpcs:ignore WordPress.Security.EscapeOutput -- core image markup ?></div>
					<?php endif; ?>
					<div class="acorn-testimonials__quote">
						<?php echo $mark; // phpcs:ignore WordPress.Security.EscapeOutput -- static svg ?>
						<blockquote><p><?php echo nl2br( esc_html( $item['quote'] ) ); ?></p></blockquote>
						<div class="acorn-testimonials__foot">
							<p class="acorn-testimonials__person">
								<span class="acorn-testimonials__name">- <?php echo esc_html( $item['name'] ); ?></span>
								<?php if ( $detail !== '' ) : ?>
									<span class="acorn-testimonials__detail"><?php echo esc_html( $detail ); ?></span>
								<?php endif; ?>
							</p>
							<?php if ( $item['link'] !== '' ) : ?>
								<a class="acorn-testimonials__link" href="<?php echo esc_url( $item['link'] ); ?>"><?php esc_html_e( 'See the work', 'acorn-site-customizations' ); ?><span class="screen-reader-text"> <?php echo esc_html( sprintf( __( 'for %s', 'acorn-site-customizations' ), $item['company'] !== '' ? $item['company'] : $item['name'] ) ); ?></span></a>
							<?php endif; ?>
						</div>
					</div>
				</div>
			</div>
		<?php endforeach; ?>
		<?php if ( $slider ) : ?>
			<div class="acorn-testimonials__dots" role="group" aria-label="<?php esc_attr_e( 'Choose a testimonial', 'acorn-site-customizations' ); ?>" hidden>
				<?php foreach ( $items as $i => $item ) : ?>
					<button type="button" class="acorn-testimonials__dot" aria-label="<?php echo esc_attr( $item['company'] !== '' ? $item['company'] : $item['name'] ); ?>"<?php echo $i === 0 ? ' aria-current="true"' : ''; ?>></button>
				<?php endforeach; ?>
			</div>
		<?php endif; ?>
	</div>
</section>
