<?php
/**
 * Point list, "House skyline" layout: one dashed line runs along the street and over the houses, and each
 * point hangs off it. Desktop: points alternate below (street) and above (roof peaks). Tablets and phones:
 * the street turns down the left side and the points follow it.
 *
 * $args['intro']    lead-in above ('' = none)
 * $args['points']   list of [ 'lead' => bold opening words or '', 'text' => the rest ]
 * $args['el_class'] extra classes
 *
 * Theme override: acorn-site-customizations/template-parts/point-skyline.php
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

// Each house: its outline from left to right, then its doors and windows (x, y, width, height).
// Measured from the middle of the house at street level; up is negative. The roof peak sits at x = 0.
$acorn_houses = [
	[ [ [ -56, 0 ], [ -56, -80 ], [ -66, -80 ], [ 0, -146 ], [ 24, -122 ], [ 24, -150 ], [ 38, -150 ], [ 38, -108 ], [ 66, -80 ], [ 56, -80 ], [ 56, 0 ] ], [ [ -12, -44, 24, 44 ], [ -42, -62, 20, 20 ], [ 24, -62, 20, 20 ] ] ],
	[ [ [ -44, 0 ], [ -44, -134 ], [ -54, -134 ], [ 0, -188 ], [ 54, -134 ], [ 44, -134 ], [ 44, 0 ] ], [ [ -11, -42, 22, 42 ], [ -32, -116, 18, 24 ], [ 14, -116, 18, 24 ], [ -32, -72, 18, 20 ], [ 14, -72, 18, 20 ] ] ],
	[ [ [ -64, 0 ], [ -64, -58 ], [ -74, -58 ], [ -44, -80 ], [ -44, -118 ], [ -30, -118 ], [ -30, -90 ], [ 0, -112 ], [ 74, -58 ], [ 64, -58 ], [ 64, 0 ] ], [ [ -50, -42, 34, 20 ], [ -2, -42, 20, 42 ], [ 32, -42, 20, 20 ] ] ],
	[ [ [ -54, 0 ], [ -54, -78 ], [ -60, -78 ], [ -38, -128 ], [ 0, -154 ], [ 38, -128 ], [ 60, -78 ], [ 54, -78 ], [ 54, 0 ] ], [ [ -24, -54, 48, 54 ], [ -10, -110, 20, 20 ] ] ],
	[ [ [ -48, 0 ], [ -48, -100 ], [ -58, -100 ], [ 0, -172 ], [ 66, -72 ], [ 56, -72 ], [ 56, 0 ] ], [ [ -34, -42, 22, 42 ], [ 4, -60, 36, 22 ], [ -34, -92, 22, 24 ] ] ],
	[ [ [ -62, 0 ], [ -62, -80 ], [ -70, -80 ], [ 0, -140 ], [ 32, -112 ], [ 32, -60 ], [ 68, -60 ], [ 68, 0 ] ], [ [ -46, -62, 20, 20 ], [ -14, -44, 22, 44 ], [ 38, -42, 24, 42 ] ] ],
];
$acorn_peaks  = [ 146, 188, 112, 154, 172, 140 ];

/** Houses at the given centers, joined by one dashed line. $start opens the path; it then runs to $end. */
$acorn_street = static function ( array $centers, int $ground, float $scale, string $start, int $end ) use ( $acorn_houses ) : string {
	$fills = $details = '';
	$path  = $start;
	foreach ( $centers as $i => $center ) {
		[ $outline, $openings ] = $acorn_houses[ $i % count( $acorn_houses ) ];
		$corners = [];
		foreach ( $outline as [ $x, $y ] ) {
			$corners[] = round( $center + $x * $scale, 1 ) . ' ' . round( $ground + $y * $scale, 1 );
		}
		$path  .= ' L' . implode( ' L', $corners );
		$fills .= '<polygon class="acorn-skyline__wall" points="' . implode( ' ', $corners ) . '"/>';
		foreach ( $openings as [ $x, $y, $w, $h ] ) {
			$details .= sprintf( '<rect class="acorn-skyline__opening" x="%s" y="%s" width="%s" height="%s"/>', round( $center + $x * $scale, 1 ), round( $ground + $y * $scale, 1 ), round( $w * $scale, 1 ), round( $h * $scale, 1 ) );
		}
	}
	return $fills . $details . '<path class="acorn-skyline__line" d="' . $path . " L$end $ground\"/>";
};

// Desktop drawing: points sit half a column apart, odd ones on the street and even ones on a peak.
$acorn_count   = count( $acorn_points );
$acorn_half    = 1260 / ( $acorn_count + 1 );
$acorn_scale   = min( 1, 2 * $acorn_half / 170 );
$acorn_ground  = 238;
$acorn_centers = [];
$acorn_marks   = '';
for ( $acorn_i = 0; $acorn_i < $acorn_count; $acorn_i++ ) {
	$acorn_x = round( $acorn_half * ( $acorn_i + 1 ), 1 );
	if ( $acorn_i % 2 ) {
		$acorn_y         = round( $acorn_ground - $acorn_peaks[ count( $acorn_centers ) % 6 ] * $acorn_scale, 1 );
		$acorn_centers[] = $acorn_x;
		$acorn_from      = 0;
		$acorn_to        = $acorn_y;
	} else {
		$acorn_y    = $acorn_ground;
		$acorn_from = $acorn_y;
		$acorn_to   = 284;
	}
	$acorn_marks .= "<line class=\"acorn-skyline__leader\" x1=\"$acorn_x\" y1=\"$acorn_from\" x2=\"$acorn_x\" y2=\"$acorn_to\"/>";
	$acorn_marks .= "<circle class=\"acorn-skyline__dot\" cx=\"$acorn_x\" cy=\"$acorn_y\" r=\"8\"/>";
}
// phpcs:disable WordPress.Security.EscapeOutput -- the drawings are built from the numbers above only.
?>
<div class="<?php echo esc_attr( trim( 'acorn-skyline ' . ( $args['el_class'] ?? '' ) ) ); ?>" style="--acorn-skyline-tracks: <?php echo $acorn_count + 1; ?>">
	<?php if ( ! empty( $args['intro'] ) ) : ?>
		<h3 class="acorn-skyline__intro"><?php echo esc_html( $args['intro'] ); ?></h3>
	<?php endif; ?>
	<svg class="acorn-skyline__street acorn-skyline__street--small" width="690" height="196" viewBox="0 0 690 196" aria-hidden="true" focusable="false"><?php echo $acorn_street( [ 80, 184, 292, 404, 512, 628 ], 166, 0.8, 'M8 196 L8 180 Q8 166 22 166', 2400 ); ?></svg>
	<div class="acorn-skyline__stage">
		<svg class="acorn-skyline__street acorn-skyline__street--wide" viewBox="0 0 1260 286" aria-hidden="true" focusable="false"><?php echo $acorn_street( $acorn_centers, $acorn_ground, $acorn_scale, "M-1500 $acorn_ground", 2760 ) . $acorn_marks; ?></svg>
		<ul class="acorn-skyline__list">
			<?php foreach ( $acorn_points as $acorn_i => $acorn_point ) : ?>
				<li class="acorn-skyline__item acorn-skyline__item--<?php echo $acorn_i % 2 ? 'roof' : 'street'; ?>" style="--acorn-skyline-at: <?php echo (int) $acorn_i + 1; ?>">
					<?php if ( '' !== $acorn_point['lead'] ) : ?>
						<strong><?php echo esc_html( $acorn_point['lead'] ); ?></strong>
					<?php endif; ?>
					<?php echo esc_html( $acorn_point['text'] ); ?>
				</li>
			<?php endforeach; ?>
		</ul>
	</div>
</div>
