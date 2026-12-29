<?php
/**
 * Quote rotator: [acorn_quote_rotator] / WPBakery "Quote Rotator".
 *
 * $args['label']    optional small line above the quotes
 * $args['quotes']   list of [ quote, name, title ]
 * $args['interval'] seconds per quote
 * $args['el_class'] extra classes
 *
 * Uses the .acorn-callout card. Every quote sits in the same grid cell, so the card is as
 * tall as the longest one and doesn't change size. The first quote is visible without
 * JavaScript; assets/rotator.js moves .is-active along.
 *
 * Theme override: acorn-site-customizations/template-parts/quote-rotator.php
 *
 * @package acorn-site-customizations
 */
if ( ! defined( 'ABSPATH' ) ) {
	exit; // if accessed directly
}

$acorn_quotes = $args['quotes'] ?? [];
if ( ! $acorn_quotes ) {
	return;
}
$acorn_classes = trim( 'acorn-callout acorn-quote-rotator ' . ( $args['el_class'] ?? '' ) );
?>
<div class="<?php echo esc_attr( $acorn_classes ); ?>" data-acorn-rotator data-interval="<?php echo esc_attr( (string) ( $args['interval'] ?? 7 ) ); ?>">
	<div class="acorn-callout__inner">
		<?php if ( ! empty( $args['label'] ) ) : ?>
			<p class="acorn-callout__label"><?php echo esc_html( $args['label'] ); ?></p>
		<?php endif; ?>
		<div class="acorn-quote-rotator__quotes">
			<?php foreach ( $acorn_quotes as $acorn_i => $acorn_quote ) : ?>
				<figure data-acorn-rotator-item class="acorn-quote-rotator__quote<?php echo $acorn_i === 0 ? ' is-active' : ''; ?>"<?php echo $acorn_i === 0 ? '' : ' aria-hidden="true"'; ?>>
					<blockquote class="acorn-callout__text"><p><?php echo esc_html( $acorn_quote['quote'] ); ?></p></blockquote>
					<?php if ( $acorn_quote['name'] !== '' || $acorn_quote['title'] !== '' ) : ?>
						<figcaption class="acorn-quote-rotator__cite">
							<?php if ( $acorn_quote['name'] !== '' ) : ?>
								<span class="acorn-quote-rotator__name"><?php echo esc_html( $acorn_quote['name'] ); ?></span>
							<?php endif; ?>
							<?php if ( $acorn_quote['title'] !== '' ) : ?>
								<span class="acorn-quote-rotator__title"><?php echo esc_html( $acorn_quote['title'] ); ?></span>
							<?php endif; ?>
						</figcaption>
					<?php endif; ?>
				</figure>
			<?php endforeach; ?>
		</div>
	</div>
</div>
