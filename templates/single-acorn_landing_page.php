<?php
/**
 * Single landing page: Salient's page.php layout (header, builder content, footer)
 * without the blog post header Salient's single.php prints, and without the top navigation. The title lives in the builder
 * (the "Landing Page Title" element).
 *
 * To customize per theme, copy this to the theme as single-acorn_landing_page.php; the theme's file wins.
 *
 * @package acorn-site-customizations
 */
if ( ! defined( 'ABSPATH' ) ) {
	exit; // if accessed directly
}

// Salient's header without the top navigation (template-parts/landing-header.php).
echo Acorn_Lander_Functions::render_template_part( 'landing-header' ); // phpcs:ignore WordPress.Security.EscapeOutput

$acorn_full_screen_rows = function_exists( 'nectar_get_full_page_options' )
	? ( nectar_get_full_page_options()['page_full_screen_rows'] ?? '' ) === 'on'
	: false;
?>
<div class="container-wrap">
	<div class="<?php echo $acorn_full_screen_rows ? '' : 'container'; ?> main-content" role="main">
		<div class="<?php echo esc_attr( apply_filters( 'nectar_main_container_row_class_name', 'row' ) ); ?>">
			<?php
			if ( function_exists( 'nectar_hook_before_content' ) ) {
				nectar_hook_before_content();
			}

			while ( have_posts() ) :
				the_post();
				the_content();
			endwhile;

			if ( function_exists( 'nectar_hook_after_content' ) ) {
				nectar_hook_after_content();
			}
			?>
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
