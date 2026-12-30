<?php
/**
 * Acorn_Blog
 *
 * How single posts differ from stock Salient: the "back" link, the "By Acorn Marketing" byline and the related
 * posts heading.
 *
 * These used to be edits inside Salient's own files, which every theme update erased. They are done with hooks here
 * so the theme stays exactly as shipped: never edit files in themes/salient. If a Salient update renames one of
 * these hooks or changes the markup, the page falls back to Salient's own layout; nothing breaks.
 *
 * What replaced what (Salient 18.4.2 -> here):
 *   includes/partials/single-post/post-header-no-img-regular.php   start_post_header(), end_post_header()
 *   nectar/helpers/blog.php                                        related_posts_heading()
 *
 * The blog list and the category/tag pages had edits too (standard-featured-img-left/entry.php and
 * nectar/helpers/page-header.php). Those were left out on purpose: the index pages are being redesigned, and are
 * stock Salient until then.
 *
 * The am-* classes are styled in the site's own custom CSS (Salient's options), so keep their names.
 * The rest is in assets/blog.css.
 *
 * @package acorn-site-customizations
 */
if ( ! defined( 'ABSPATH' ) ) {
	exit; // if accessed directly
}

class Acorn_Blog {

    /** Post types whose single page gets the back link and byline. */
    const POST_TYPES = [ 'post', 'marketing-spotlight' ];

    private static $buffering = false;

    public static function run() : void {
        // The post header has no hook after its title, so it is captured between these two and rearranged.
        add_action( 'nectar_before_post_title', [ self::class, 'start_post_header' ], 99 );
        add_action( 'nectar_hook_before_content', [ self::class, 'end_post_header' ], 0 );

        add_filter( 'gettext_salient', [ self::class, 'related_posts_heading' ], 10, 2 );
        add_action( 'wp_enqueue_scripts', [ self::class, 'enqueue_styles' ], 999 );
    }

    private static function blog_url() : string {
        return home_url( '/blog/' );
    }

    private static function back_link() : string {
        return '<p class="am-blog-navigation"><a href="' . esc_url( self::blog_url() ) . '">' . esc_html__( '← back', 'acorn-site-customizations' ) . '</a></p>';
    }

    private static function byline() : string {
        return esc_html__( 'By', 'acorn-site-customizations' ) . ' <a class="am-blog-author" href="' . esc_url( self::blog_url() ) . '">Acorn Marketing</a>';
    }

    public static function start_post_header() : void {
        if ( ! self::$buffering && is_singular( self::POST_TYPES ) ) {
            self::$buffering = ob_start();
        }
    }

    /** Single post: back link, title, categories, byline (Salient: categories, title). */
    public static function end_post_header() : void {
        if ( ! self::$buffering ) {
            return;
        }
        self::$buffering = false;
        $html = (string) ob_get_clean();

        $new = preg_replace_callback(
            '#(<span class="meta-category">.*?</span>)?\s*(<h1 class="entry-title">.*?</h1>)#s',
            function ( $m ) {
                $categories = $m[1] !== '' || ! function_exists( 'nectar_get_category_list' ) ? $m[1] : '<span class="meta-category">' . trim( (string) nectar_get_category_list() ) . '</span>';
                return self::back_link() . $m[2] . $categories . '<p class="acorn-post-byline">' . self::byline() . '</p>';
            },
            $html,
            1
        );
        echo $new ?? $html; // phpcs:ignore WordPress.Security.EscapeOutput -- theme markup
    }

    /** The heading over related posts, when Salient's option for it is "You May Also Like". */
    public static function related_posts_heading( $translation, $text ) {
        return $text === 'You May Also Like' ? __( 'Related Insights & Spotlights', 'acorn-site-customizations' ) : $translation;
    }

    public static function enqueue_styles() : void {
        if ( ! is_singular( self::POST_TYPES ) ) {
            return;
        }
        $file = plugin_dir_path( ACORN_LANDER_FILE ) . 'assets/blog.css';
        wp_enqueue_style( 'acorn-blog', plugins_url( 'assets/blog.css', ACORN_LANDER_FILE ), [], is_readable( $file ) ? (string) filemtime( $file ) : null );
    }
}
