<?php
/**
 * Post type archive rendered from a Salient Global Section.
 *
 * Used when a published Global Section has the slug "{post-type}-archive", e.g. "marketing-spotlight-archive"
 * for /agency-spotlights/. Build the listing in that section (e.g. a Post Grid set to the post type).
 * Delete or unpublish the section and the archive goes back to Salient's normal blog loop.
 *
 * To customize per theme, copy this to the theme as archive-{post_type}.php; the theme's file wins.
 *
 * @package acorn-site-customizations
 */
if ( ! defined( 'ABSPATH' ) ) {
	exit; // if accessed directly
}

$acorn_section_id = (int) get_query_var( 'acorn_archive_section_id' );

get_header(); ?>

<div class="container-wrap">
	<div class="container main-content">
		<div class="row">
			<?php echo do_shortcode( '[nectar_global_section id="' . $acorn_section_id . '"]' ); ?>
		</div>
	</div>
	<?php
	if ( function_exists( 'nectar_hook_before_container_wrap_close' ) ) {
		nectar_hook_before_container_wrap_close();
	}
	?>
</div>

<?php
get_footer();
