<?php
/**
 * Acorn_Lander_Functions
 *
 * Registers post types, taxonomies and post meta. Loaded on every request.
 * Acorn_Lander_Admin (lib/class-acorn-lander-admin.php) extends this in wp-admin only.
 *
 * @package acorn-site-customizations
 */
if ( ! defined( 'ABSPATH' ) ) {
	exit; // if accessed directly
}

class Acorn_Lander_Functions {

    /** Option that stores the last rewrite signature, so rules flush once when post types change. */
    const REWRITE_OPTION = 'acorn_lander_rewrite_signature';

    protected $post_types = [];
    protected $taxonomies = [];
    protected $version = '';

    /**
     * Create the instance (base or subclass) and attach its hooks.
     */
    public static function run( array $post_types, array $taxonomies = [], string $version = '' ) : Acorn_Lander_Functions
    {
        $instance = new static( $post_types, $taxonomies, $version );
        $instance->add_hooks();
        return $instance;
    }

    protected function __construct( array $post_types, array $taxonomies, string $version ) {
        $this->post_types = $post_types;
        $this->taxonomies = $taxonomies;
        $this->version    = $version;
    }

    protected function add_hooks() : void {
        add_action( 'init', [ $this, 'register_post_types' ] );
        add_action( 'init', [ $this, 'register_taxonomies' ] );
        add_action( 'init', [ $this, 'register_meta' ] );
        add_action( 'init', [ $this, 'maybe_flush_rewrite_rules' ], 99 );
        add_filter( 'map_meta_cap', [ $this, 'protect_default_terms' ], 10, 4 );
        add_filter( 'vc_check_post_type_validation', [ $this, 'allow_wpbakery' ], 10, 2 );

        // Post type archives: a Salient Global Section with the slug "{post-type}-archive" replaces the loop.
        add_filter( 'template_include', [ $this, 'archive_template' ], 99 );

        // Category and tag archives list Agency Spotlights alongside blog posts.
        add_action( 'pre_get_posts', [ $this, 'include_spotlights_in_term_archives' ] );
        add_action( 'pre_get_posts', [ $this, 'include_spotlights_in_post_lists' ] );

        // Category archives: the H1 links to the page with the category's slug (e.g. /services/graphic-design/), if any.
        // Salient's page-header.php is left alone: its hooks around the title buffer the H1 and the link goes in.
        add_action( 'nectar_archive_header_before_title', [ $this, 'start_category_title_link' ] );
        add_action( 'nectar_archive_header_after_title', [ $this, 'end_category_title_link' ] );
        add_action( 'wp_enqueue_scripts', [ $this, 'enqueue_category_title_link_style' ], 999 );
        // "Linked page" picker on Posts > Categories (overrides the same-slug match).
        add_action( 'init', [ $this, 'register_category_linked_page_meta' ] );
        add_action( 'category_add_form_fields', [ $this, 'category_linked_page_add_field' ] );
        add_action( 'category_edit_form_fields', [ $this, 'category_linked_page_edit_field' ] );
        add_action( 'created_category', [ $this, 'save_category_linked_page' ] );
        add_action( 'edited_category', [ $this, 'save_category_linked_page' ] );

        // Singles: templates/single-{post_type}.php (e.g. landing pages without Salient's post header).
        add_filter( 'template_include', [ $this, 'single_template' ], 99 );

        // Front-end styles for single landing pages (after Salient's, so equal-specificity rules win).
        add_action( 'wp_enqueue_scripts', [ $this, 'enqueue_landing_styles' ], 999 );

        // Before WordPress guesses a page for the missing address (10).
        add_action( 'template_redirect', [ $this, 'redirect_old_spotlight_urls' ], 5 );

        // [acorn_project_spotlights_button] + its WPBakery element.
        add_shortcode( 'acorn_project_spotlights_button', [ $this, 'project_spotlights_button_shortcode' ] );
        add_action( 'vc_before_init', [ $this, 'map_project_spotlights_button' ] );

        // [acorn_stacked_heading] + its WPBakery element: templates/template-parts/stacked-heading.php.
        add_shortcode( 'acorn_stacked_heading', [ $this, 'stacked_heading_shortcode' ] );
        add_action( 'vc_before_init', [ $this, 'map_stacked_heading' ] );

        // [acorn_brand_rotator] + its WPBakery element: templates/template-parts/brand-rotator.php.
        add_shortcode( 'acorn_brand_rotator', [ $this, 'brand_rotator_shortcode' ] );
        add_action( 'vc_before_init', [ $this, 'map_brand_rotator' ] );

        // [acorn_quote_rotator] + its WPBakery element: templates/template-parts/quote-rotator.php.
        add_shortcode( 'acorn_quote_rotator', [ $this, 'quote_rotator_shortcode' ] );
        add_action( 'vc_before_init', [ $this, 'map_quote_rotator' ] );

        // [acorn_stats] + its WPBakery element: templates/template-parts/stats.php.
        add_shortcode( 'acorn_stats', [ $this, 'stats_shortcode' ] );
        add_action( 'vc_before_init', [ $this, 'map_stats' ] );

        // [acorn_benefits] + its WPBakery element: templates/template-parts/benefits.php.
        add_shortcode( 'acorn_benefits', [ $this, 'benefits_shortcode' ] );
        add_action( 'vc_before_init', [ $this, 'map_benefits' ] );

        // [acorn_work_mosaic] + its WPBakery element: templates/template-parts/work-mosaic.php.
        add_shortcode( 'acorn_work_mosaic', [ $this, 'work_mosaic_shortcode' ] );
        add_action( 'vc_before_init', [ $this, 'map_work_mosaic' ] );

        // [acorn_point_list] + its WPBakery element: templates/template-parts/point-list.php.
        add_shortcode( 'acorn_point_list', [ $this, 'point_list_shortcode' ] );
        add_action( 'vc_before_init', [ $this, 'map_point_list' ] );

        // [acorn_contact_form] + its WPBakery element: templates/template-parts/contact-form.php.
        add_shortcode( 'acorn_contact_form', [ $this, 'contact_form_shortcode' ] );
        add_action( 'vc_before_init', [ $this, 'map_contact_form' ] );

        // [acorn_landing_title] + its WPBakery element: templates/template-parts/landing-title.php.
        add_shortcode( 'acorn_landing_title', [ $this, 'landing_title_shortcode' ] );
        add_action( 'vc_before_init', [ $this, 'map_landing_title' ] );

        // [acorn_spotlight_cta] + its WPBakery element: templates/template-parts/spotlight-cta.php.
        // Meant for the "Agency Spotlight CTA" Global Section (single agency spotlights, before the footer).
        add_shortcode( 'acorn_spotlight_cta', [ $this, 'spotlight_cta_shortcode' ] );
        add_action( 'vc_before_init', [ $this, 'map_spotlight_cta' ] );
        add_action( 'wp_enqueue_scripts', [ $this, 'enqueue_spotlight_styles' ], 999 );

        // [acorn_testimonials] + its WPBakery element: templates/template-parts/testimonials.php.
        // Meant for the "Industry Testimonials" Global Section; shows the viewed page's industry only.
        add_shortcode( 'acorn_testimonials', [ $this, 'testimonials_shortcode' ] );
        add_action( 'vc_before_init', [ $this, 'map_testimonials' ] );
        add_action( 'wp_enqueue_scripts', [ $this, 'enqueue_testimonials_styles' ], 999 );
    }

    /* ------------------------------------------------------------------
     * Template parts
     * ------------------------------------------------------------------ */

    /**
     * Render a template part to a string. The theme can override it by adding
     * acorn-site-customizations/template-parts/{name}.php; otherwise the plugin's templates/template-parts/{name}.php.
     * $args reaches the template as $args (post_id is always set: the page being viewed).
     */
    public static function render_template_part( string $name, array $args = [] ) : string {
        $name = sanitize_file_name( $name );
        $file = locate_template( 'acorn-site-customizations/template-parts/' . $name . '.php' );
        if ( ! $file ) {
            $file = plugin_dir_path( ACORN_LANDER_FILE ) . 'templates/template-parts/' . $name . '.php';
        }
        if ( ! is_readable( $file ) ) {
            return '';
        }

        $args += [ 'post_id' => get_queried_object_id() ];
        ob_start();
        load_template( $file, false, $args );
        return (string) ob_get_clean();
    }

    public function landing_title_shortcode( $atts ) : string {
        $atts = shortcode_atts( [ 'headline' => '', 'el_class' => '' ], $atts, 'acorn_landing_title' );
        $html = self::render_template_part( 'landing-title', [
            'headline' => trim( wp_specialchars_decode( (string) $atts['headline'], ENT_QUOTES ) ),
            'el_class' => $atts['el_class'],
        ] );
        return $atts['el_class'] && $html
            ? '<div class="' . esc_attr( $atts['el_class'] ) . '">' . $html . '</div>'
            : $html;
    }

    /** Stacked heading colors: WPBakery dropdown label => CSS modifier (landing.css). */
    const HEADING_COLORS = [
        'Extra color 1 (gold)'     => 'extra-color-1',
        'Gradient (olive to gold)' => 'gradient',
        'Accent (olive)'         => 'accent',
        'Extra color 2 (orange)' => 'extra-color-2',
        'White'                  => 'white',
    ];

    /**
     * Huge heading, one word (or line) per row, whose first and last lines can be cut off by
     * the row edges. Put it in a row with 0 top/bottom padding.
     */
    public function stacked_heading_shortcode( $atts, $content = null ) : string {
        $atts = shortcode_atts( [
            'lines'    => '',
            'tag'      => 'h2',
            'color'    => 'extra-color-1',
            'crop'     => '30',
            'el_class' => '',
        ], $atts, 'acorn_stacked_heading' );

        // WPBakery's textarea saves line breaks as <br />; accept those, real newlines or "|".
        $raw   = str_ireplace( [ '<br />', '<br/>', '<br>', '|' ], "\n", wp_specialchars_decode( (string) $atts['lines'] ) );
        $lines = array_values( array_filter( array_map( 'trim', explode( "\n", wp_strip_all_tags( $raw ) ) ), 'strlen' ) );
        if ( ! $lines ) {
            return '';
        }

        return self::render_template_part( 'stacked-heading', [
            'lines'    => $lines,
            'tag'      => in_array( $atts['tag'], [ 'h1', 'h2', 'h3', 'p', 'div' ], true ) ? $atts['tag'] : 'h2',
            'color'    => in_array( $atts['color'], self::HEADING_COLORS, true ) ? $atts['color'] : 'extra-color-1',
            'crop'     => max( 0, min( 60, (int) $atts['crop'] ) ),
            'el_class' => $atts['el_class'],
        ] );
    }

    public function map_stacked_heading() : void {
        if ( ! function_exists( 'vc_map' ) ) {
            return;
        }
        vc_map( [
            'name'        => __( 'Stacked Heading', 'acorn-site-customizations' ),
            'base'        => 'acorn_stacked_heading',
            'icon'        => 'icon-wpb-ui-custom_heading',
            'category'    => __( 'Acorn', 'acorn-site-customizations' ),
            'description' => __( 'Huge stacked words, cropped by the row edges', 'acorn-site-customizations' ),
            'params'      => [
                [
                    'type'        => 'textarea',
                    'heading'     => __( 'Lines', 'acorn-site-customizations' ),
                    'param_name'  => 'lines',
                    'description' => __( 'One word or line per row (or separate with |).', 'acorn-site-customizations' ),
                    'admin_label' => true,
                ],
                [
                    'type'       => 'dropdown',
                    'heading'    => __( 'Color', 'acorn-site-customizations' ),
                    'param_name' => 'color',
                    'value'      => self::HEADING_COLORS,
                    'std'        => 'extra-color-1',
                ],
                [
                    'type'        => 'textfield',
                    'heading'     => __( 'Crop (%)', 'acorn-site-customizations' ),
                    'param_name'  => 'crop',
                    'value'       => '30',
                    'description' => __( 'How much of the first line\'s top and the last line\'s bottom is cut off (share of the capital letter height). For edge-to-edge cropping, give the row 0 top/bottom padding.', 'acorn-site-customizations' ),
                ],
                [
                    'type'       => 'dropdown',
                    'heading'    => __( 'HTML tag', 'acorn-site-customizations' ),
                    'param_name' => 'tag',
                    'value'      => [ 'h2' => 'h2', 'h1' => 'h1', 'h3' => 'h3', 'p' => 'p', 'div' => 'div' ],
                    'std'        => 'h2',
                ],
                [
                    'type'       => 'textfield',
                    'heading'    => __( 'Extra class name', 'acorn-site-customizations' ),
                    'param_name' => 'el_class',
                ],
            ],
        ] );
    }

    /**
     * Brand rotator: images only, one at a time, locked to the right of its column, snapping
     * (no transition) to the next. No captions, no indicators. The brand name is the alt text
     * when the image has none in the media library.
     * It fills its column without adding height, so the column's height comes from the row
     * (e.g. the Stacked Heading next to it).
     */
    public function brand_rotator_shortcode( $atts ) : string {
        $atts  = shortcode_atts( [ 'brands' => '', 'interval' => '5', 'max_width' => '400', 'el_class' => '' ], $atts, 'acorn_brand_rotator' );
        $items = function_exists( 'vc_param_group_parse_atts' )
            ? (array) vc_param_group_parse_atts( $atts['brands'] )
            : (array) json_decode( urldecode( $atts['brands'] ), true );

        $brands = [];
        foreach ( $items as $item ) {
            $image = (int) ( $item['image'] ?? 0 );
            $name  = trim( (string) ( $item['name'] ?? '' ) );
            if ( ! $image ) {
                continue;
            }
            $brands[] = [ 'image' => $image, 'name' => $name ];
        }
        if ( ! $brands ) {
            return '';
        }

        if ( count( $brands ) > 1 ) {
            self::enqueue_rotator_script();
        }

        return self::render_template_part( 'brand-rotator', [
            'brands'   => $brands,
            'interval'  => max( 2, min( 30, (float) $atts['interval'] ) ),
            'max_width' => max( 50, min( 2000, (int) $atts['max_width'] ?: 400 ) ),
            'el_class'  => $atts['el_class'],
        ] );
    }

    /** assets/rotator.js: shared by the brand and quote rotators. Printed in the footer. */
    public static function enqueue_rotator_script() : void {
        $js = plugin_dir_path( ACORN_LANDER_FILE ) . 'assets/rotator.js';
        wp_enqueue_script( 'acorn-rotator', plugins_url( 'assets/rotator.js', ACORN_LANDER_FILE ), [], file_exists( $js ) ? (string) filemtime( $js ) : null, true );
    }

    /**
     * Quote rotator: the dark olive callout card, showing one quote at a time with the
     * person's name and title under it, snapping (no transition) to the next. The card is
     * sized for the longest quote, so it never changes size as quotes change.
     */
    public function quote_rotator_shortcode( $atts ) : string {
        $atts  = shortcode_atts( [ 'label' => '', 'quotes' => '', 'interval' => '7', 'el_class' => '' ], $atts, 'acorn_quote_rotator' );
        $items = function_exists( 'vc_param_group_parse_atts' )
            ? (array) vc_param_group_parse_atts( $atts['quotes'] )
            : (array) json_decode( urldecode( $atts['quotes'] ), true );

        $quotes = [];
        foreach ( $items as $item ) {
            $quote = trim( (string) ( $item['quote'] ?? '' ) );
            if ( $quote === '' ) {
                continue;
            }
            $quotes[] = [
                'quote' => $quote,
                'name'  => trim( (string) ( $item['name'] ?? '' ) ),
                'title' => trim( (string) ( $item['title'] ?? '' ) ),
            ];
        }
        if ( ! $quotes ) {
            return '';
        }

        if ( count( $quotes ) > 1 ) {
            self::enqueue_rotator_script();
        }

        return self::render_template_part( 'quote-rotator', [
            'label'    => trim( (string) $atts['label'] ),
            'quotes'   => $quotes,
            'interval' => max( 2, min( 60, (float) $atts['interval'] ) ),
            'el_class' => $atts['el_class'],
        ] );
    }

    public function map_quote_rotator() : void {
        if ( ! function_exists( 'vc_map' ) ) {
            return;
        }
        vc_map( [
            'name'        => __( 'Quote Rotator', 'acorn-site-customizations' ),
            'base'        => 'acorn_quote_rotator',
            'icon'        => 'icon-wpb-ui-custom_heading',
            'category'    => __( 'Acorn', 'acorn-site-customizations' ),
            'description' => __( 'Quotes with name and title in the olive callout card', 'acorn-site-customizations' ),
            'params'      => [
                [
                    'type'        => 'textfield',
                    'heading'     => __( 'Label', 'acorn-site-customizations' ),
                    'param_name'  => 'label',
                    'description' => __( 'Small uppercase line above the quotes. Optional.', 'acorn-site-customizations' ),
                ],
                [
                    'type'       => 'param_group',
                    'heading'    => __( 'Quotes', 'acorn-site-customizations' ),
                    'param_name' => 'quotes',
                    'params'     => [
                        [
                            'type'       => 'textarea',
                            'heading'    => __( 'Quote', 'acorn-site-customizations' ),
                            'param_name' => 'quote',
                        ],
                        [
                            'type'        => 'textfield',
                            'heading'     => __( 'Name', 'acorn-site-customizations' ),
                            'param_name'  => 'name',
                            'admin_label' => true,
                        ],
                        [
                            'type'       => 'textfield',
                            'heading'    => __( 'Title', 'acorn-site-customizations' ),
                            'param_name' => 'title',
                            'description' => __( 'e.g. VP of Marketing, Company', 'acorn-site-customizations' ),
                        ],
                    ],
                ],
                [
                    'type'       => 'textfield',
                    'heading'    => __( 'Seconds per quote', 'acorn-site-customizations' ),
                    'param_name' => 'interval',
                    'value'      => '7',
                ],
                [
                    'type'       => 'textfield',
                    'heading'    => __( 'Extra class name', 'acorn-site-customizations' ),
                    'param_name' => 'el_class',
                ],
            ],
        ] );
    }

    public function map_brand_rotator() : void {
        if ( ! function_exists( 'vc_map' ) ) {
            return;
        }
        vc_map( [
            'name'        => __( 'Brand Rotator', 'acorn-site-customizations' ),
            'base'        => 'acorn_brand_rotator',
            'icon'        => 'icon-wpb-images-carousel',
            'category'    => __( 'Acorn', 'acorn-site-customizations' ),
            'description' => __( 'Brand images on the right that snap to the next', 'acorn-site-customizations' ),
            'params'      => [
                [
                    'type'       => 'param_group',
                    'heading'    => __( 'Brands', 'acorn-site-customizations' ),
                    'param_name' => 'brands',
                    'params'     => [
                        [
                            'type'        => 'attach_image',
                            'heading'     => __( 'Image', 'acorn-site-customizations' ),
                            'param_name'  => 'image',
                            'description' => __( 'Transparent PNG/WebP works best on dark rows.', 'acorn-site-customizations' ),
                        ],
                        [
                            'type'        => 'textfield',
                            'heading'     => __( 'Brand name', 'acorn-site-customizations' ),
                            'param_name'  => 'name',
                            'admin_label' => true,
                            'description' => __( 'Not shown. Used as the alt text if the image has none.', 'acorn-site-customizations' ),
                        ],
                    ],
                ],
                [
                    'type'        => 'textfield',
                    'heading'     => __( 'Seconds per brand', 'acorn-site-customizations' ),
                    'param_name'  => 'interval',
                    'value'       => '5',
                ],
                [
                    'type'        => 'textfield',
                    'heading'     => __( 'Max logo width (px)', 'acorn-site-customizations' ),
                    'param_name'  => 'max_width',
                    'value'       => '400',
                    'description' => __( 'Logos scale down to fit; none is wider than this.', 'acorn-site-customizations' ),
                ],
                [
                    'type'       => 'textfield',
                    'heading'    => __( 'Extra class name', 'acorn-site-customizations' ),
                    'param_name' => 'el_class',
                ],
            ],
        ] );
    }

    /** Stat colors: WPBakery dropdown label => CSS modifier (landing.css). */
    const STAT_COLORS = [
        'Accent (olive)'         => 'accent',
        'Extra color 2 (orange)' => 'extra-color-2',
        'Extra color 3 (black)'  => 'extra-color-3',
    ];

    /**
     * Row of figures (value + label) in a bordered box, e.g. "23 yrs / Foodservice focus".
     * WPBakery stores the repeatable items as a urlencoded JSON param group.
     */
    public function stats_shortcode( $atts ) : string {
        $atts  = shortcode_atts( [ 'stats' => '', 'el_class' => '' ], $atts, 'acorn_stats' );
        $items = function_exists( 'vc_param_group_parse_atts' )
            ? (array) vc_param_group_parse_atts( $atts['stats'] )
            : (array) json_decode( urldecode( $atts['stats'] ), true );

        $stats = [];
        foreach ( $items as $item ) {
            $value = trim( (string) ( $item['value'] ?? '' ) );
            $label = trim( (string) ( $item['label'] ?? '' ) );
            if ( $value === '' && $label === '' ) {
                continue;
            }
            $color   = (string) ( $item['color'] ?? '' );
            $stats[] = [
                'value' => $value,
                'label' => $label,
                'color' => in_array( $color, self::STAT_COLORS, true ) ? $color : 'extra-color-3',
            ];
        }
        if ( ! $stats ) {
            return '';
        }

        return self::render_template_part( 'stats', [ 'stats' => $stats, 'el_class' => $atts['el_class'] ] );
    }

    public function map_stats() : void {
        if ( ! function_exists( 'vc_map' ) ) {
            return;
        }
        vc_map( [
            'name'        => __( 'Stats Row', 'acorn-site-customizations' ),
            'base'        => 'acorn_stats',
            'icon'        => 'icon-wpb-graph',
            'category'    => __( 'Acorn', 'acorn-site-customizations' ),
            'description' => __( 'Figures with labels in a bordered strip', 'acorn-site-customizations' ),
            'params'      => [
                [
                    'type'       => 'param_group',
                    'heading'    => __( 'Stats', 'acorn-site-customizations' ),
                    'param_name' => 'stats',
                    'params'     => [
                        [
                            'type'        => 'textfield',
                            'heading'     => __( 'Value', 'acorn-site-customizations' ),
                            'param_name'  => 'value',
                            'description' => __( 'e.g. 23 yrs, 140+, 42%', 'acorn-site-customizations' ),
                            'admin_label' => true,
                        ],
                        [
                            'type'       => 'textfield',
                            'heading'    => __( 'Label', 'acorn-site-customizations' ),
                            'param_name' => 'label',
                        ],
                        [
                            'type'       => 'dropdown',
                            'heading'    => __( 'Value color', 'acorn-site-customizations' ),
                            'param_name' => 'color',
                            'value'      => self::STAT_COLORS,
                            'std'        => 'extra-color-3',
                        ],
                    ],
                ],
                [
                    'type'       => 'textfield',
                    'heading'    => __( 'Extra class name', 'acorn-site-customizations' ),
                    'param_name' => 'el_class',
                ],
            ],
        ] );
    }

    /**
     * Benefits stripe: numbered items (01, 02, 03...) in a row under a light grey rule.
     * Colors are the Stats Row's (STAT_COLORS); items left unset cycle olive, orange, black.
     */
    public function benefits_shortcode( $atts ) : string {
        $atts  = shortcode_atts( [ 'eyebrow' => '', 'items' => '', 'el_class' => '' ], $atts, 'acorn_benefits' );
        $parts = function_exists( 'vc_param_group_parse_atts' )
            ? (array) vc_param_group_parse_atts( $atts['items'] )
            : (array) json_decode( urldecode( $atts['items'] ), true );

        $cycle = array_values( self::STAT_COLORS );
        $items = [];
        foreach ( $parts as $part ) {
            $title = trim( (string) ( $part['title'] ?? '' ) );
            $text  = trim( (string) ( $part['text'] ?? '' ) );
            if ( $title === '' && $text === '' ) {
                continue;
            }
            $color   = (string) ( $part['color'] ?? '' );
            $items[] = [
                'title' => $title,
                'text'  => $text,
                'color' => in_array( $color, self::STAT_COLORS, true ) ? $color : $cycle[ count( $items ) % count( $cycle ) ],
            ];
        }

        return self::render_template_part( 'benefits', [
            'eyebrow'  => trim( (string) $atts['eyebrow'] ),
            'items'    => $items,
            'el_class' => $atts['el_class'],
        ] );
    }

    public function map_benefits() : void {
        if ( ! function_exists( 'vc_map' ) ) {
            return;
        }
        vc_map( [
            'name'        => __( 'Benefits', 'acorn-site-customizations' ),
            'base'        => 'acorn_benefits',
            'icon'        => 'icon-wpb-ui-separator',
            'category'    => __( 'Acorn', 'acorn-site-customizations' ),
            'description' => __( 'Numbered benefits in a row under a light rule', 'acorn-site-customizations' ),
            'params'      => [
                [
                    'type'        => 'textfield',
                    'heading'     => __( 'Eyebrow', 'acorn-site-customizations' ),
                    'param_name'  => 'eyebrow',
                    'description' => __( 'Small uppercase label above the benefits. Optional.', 'acorn-site-customizations' ),
                    'admin_label' => true,
                ],
                [
                    'type'       => 'param_group',
                    'heading'    => __( 'Benefits', 'acorn-site-customizations' ),
                    'param_name' => 'items',
                    'params'     => [
                        [
                            'type'        => 'textfield',
                            'heading'     => __( 'Title', 'acorn-site-customizations' ),
                            'param_name'  => 'title',
                            'admin_label' => true,
                        ],
                        [
                            'type'       => 'textarea',
                            'heading'    => __( 'Text', 'acorn-site-customizations' ),
                            'param_name' => 'text',
                        ],
                        [
                            'type'        => 'dropdown',
                            'heading'     => __( 'Number color', 'acorn-site-customizations' ),
                            'param_name'  => 'color',
                            'value'       => [ __( 'Automatic', 'acorn-site-customizations' ) => '' ] + self::STAT_COLORS,
                            'description' => __( 'Automatic cycles olive, orange, black.', 'acorn-site-customizations' ),
                        ],
                    ],
                ],
                [
                    'type'       => 'textfield',
                    'heading'    => __( 'Extra class name', 'acorn-site-customizations' ),
                    'param_name' => 'el_class',
                ],
            ],
        ] );
    }

    /** Point list: a lead-in and any number of short points, in even columns or along a house skyline. One point per line; words before a | are bold. */
    public function point_list_shortcode( $atts ) : string {
        $atts = shortcode_atts( [ 'intro' => '', 'points' => '', 'layout' => 'columns', 'columns' => '3', 'el_class' => '' ], $atts, 'acorn_point_list' );

        // WPBakery's textarea saves line breaks as <br />; accept those or real newlines.
        $raw    = preg_replace( '#<br\s*/?>#i', "\n", wp_specialchars_decode( (string) $atts['points'], ENT_QUOTES ) );
        $points = array_values( array_filter( array_map( 'trim', explode( "\n", wp_strip_all_tags( $raw ) ) ), 'strlen' ) );
        if ( ! $points ) {
            return '';
        }
        $points = array_map( static function ( $point ) {
            [ $lead, $text ] = array_map( 'trim', array_pad( explode( '|', $point, 2 ), -2, '' ) );
            return [ 'lead' => $lead, 'text' => $text ];
        }, $points );
        return self::render_template_part( 'skyline' === $atts['layout'] ? 'point-skyline' : 'point-list', [
            'intro'    => trim( wp_specialchars_decode( (string) $atts['intro'], ENT_QUOTES ) ),
            'points'   => $points,
            'columns'  => max( 1, min( 4, (int) $atts['columns'] ) ),
            'el_class' => $atts['el_class'],
        ] );
    }

    public function map_point_list() : void {
        if ( ! function_exists( 'vc_map' ) ) {
            return;
        }
        vc_map( [
            'name'        => __( 'Point List', 'acorn-site-customizations' ),
            'base'        => 'acorn_point_list',
            'icon'        => 'icon-wpb-ui-separator',
            'category'    => __( 'Acorn', 'acorn-site-customizations' ),
            'description' => __( 'A lead-in and a long list of short points in columns', 'acorn-site-customizations' ),
            'params'      => [
                [
                    'type'        => 'textfield',
                    'heading'     => __( 'Lead-in', 'acorn-site-customizations' ),
                    'param_name'  => 'intro',
                    'admin_label' => true,
                ],
                [
                    'type'        => 'textarea',
                    'heading'     => __( 'Points', 'acorn-site-customizations' ),
                    'param_name'  => 'points',
                    'description' => __( 'One per line. To bold the opening words, put a | after them.', 'acorn-site-customizations' ),
                ],
                [
                    'type'        => 'dropdown',
                    'heading'     => __( 'Layout', 'acorn-site-customizations' ),
                    'param_name'  => 'layout',
                    'admin_label' => true,
                    'value'       => [
                        __( 'Columns', 'acorn-site-customizations' )       => 'columns',
                        __( 'House skyline', 'acorn-site-customizations' ) => 'skyline',
                    ],
                    'description' => __( 'House skyline draws one house for every two points. Best with 7 to 13.', 'acorn-site-customizations' ),
                ],
                [
                    'type'        => 'dropdown',
                    'heading'     => __( 'Columns', 'acorn-site-customizations' ),
                    'param_name'  => 'columns',
                    'dependency'  => [ 'element' => 'layout', 'value' => 'columns' ],
                    'value'       => [ '3' => '3', '2' => '2', '4' => '4', '1' => '1' ],
                    'description' => __( 'On desktop. Tablets use two at most, phones one.', 'acorn-site-customizations' ),
                ],
                [
                    'type'       => 'textfield',
                    'heading'    => __( 'Extra class name', 'acorn-site-customizations' ),
                    'param_name' => 'el_class',
                ],
            ],
        ] );
    }

    /**
     * Work mosaic: image tiles in two rows (fewer on top), client name on each; the hovered tile
     * grows. Tiles without an image are skipped.
     */
    public function work_mosaic_shortcode( $atts ) : string {
        $atts  = shortcode_atts( [ 'tiles' => '', 'height' => '460', 'el_class' => '' ], $atts, 'acorn_work_mosaic' );
        $items = function_exists( 'vc_param_group_parse_atts' )
            ? (array) vc_param_group_parse_atts( $atts['tiles'] )
            : (array) json_decode( urldecode( $atts['tiles'] ), true );

        $tiles = [];
        foreach ( $items as $item ) {
            $image = (int) ( $item['image'] ?? 0 );
            if ( ! $image || ! wp_attachment_is_image( $image ) ) {
                continue;
            }
            $tiles[] = [
                'image'   => $image,
                'client'  => trim( (string) ( $item['client'] ?? '' ) ),
                'caption' => trim( (string) ( $item['caption'] ?? '' ) ),
                'link'    => trim( (string) ( $item['link'] ?? '' ) ),
            ];
        }
        if ( ! $tiles ) {
            $tiles = self::spotlight_tiles( get_queried_object_id() );
        }
        if ( ! $tiles ) {
            return '';
        }

        // 5 tiles -> 2 on top, 3 below; 4 -> 2 + 2; 1 -> a single row.
        $top  = intdiv( count( $tiles ), 2 );
        $rows = $top ? [ array_slice( $tiles, 0, $top ), array_slice( $tiles, $top ) ] : [ $tiles ];

        return self::render_template_part( 'work-mosaic', [
            'rows'     => $rows,
            'height'   => max( 240, min( 1200, (int) $atts['height'] ?: 460 ) ),
            'el_class' => $atts['el_class'],
        ] );
    }

    /**
     * Work Mosaic tiles when none are chosen: the newest spotlights with a photo that share the page's
     * industry (sub-industries included), five tiles, one per client before any client repeats. A page with
     * no industry uses its categories; with neither, any spotlight.
     */
    private static function spotlight_tiles( int $page_id ) : array {
        $query = [
            'post_type'    => self::PROJECT_SPOTLIGHTS,
            'post_status'  => 'publish',
            'numberposts'  => 30, // enough to find five different clients
            'post__not_in' => [ $page_id ],
            'orderby'      => 'date',
            'order'        => 'DESC',
            'meta_key'     => '_thumbnail_id',
            'ignore_custom_sort' => true, // Post Types Order plugin: really newest first, not its drag-and-drop order
        ];
        foreach ( $page_id ? [ self::INDUSTRIES, 'category' ] : [] as $taxonomy ) {
            $terms = wp_get_post_terms( $page_id, $taxonomy, [ 'fields' => 'ids' ] );
            if ( $terms && ! is_wp_error( $terms ) ) {
                $query['tax_query'] = [ [ 'taxonomy' => $taxonomy, 'terms' => $terms, 'include_children' => true ] ];
                break;
            }
        }
        // Spotlights have no client field: titles open with the client's name, so the first word stands in for it.
        $first = $repeat = [];
        foreach ( get_posts( $query ) as $post ) {
            $name   = preg_replace( '/^(Project|Agency) Spotlight:\s*/i', '', $post->post_title );
            $client = strtolower( strtok( trim( $name ), ' ' ) );
            if ( isset( $first[ $client ] ) ) {
                $repeat[] = $post;
            } else {
                $first[ $client ] = $post;
            }
        }
        $posts = array_slice( array_merge( array_values( $first ), $repeat ), 0, 5 );
        return array_map( fn( $post ) => [
            'image'   => (int) ( get_post_meta( $post->ID, 'acorn_spotlight_grid_image', true ) ?: get_post_thumbnail_id( $post ) ),
            'client'  => preg_replace( '/^(Project|Agency) Spotlight:\s*/i', '', html_entity_decode( get_the_title( $post ), ENT_QUOTES, 'UTF-8' ) ),
            'caption' => '',
            'link'    => wp_make_link_relative( get_permalink( $post ) ),
        ], $posts );
    }

    public function map_work_mosaic() : void {
        if ( ! function_exists( 'vc_map' ) ) {
            return;
        }
        vc_map( [
            'name'        => __( 'Work Mosaic', 'acorn-site-customizations' ),
            'base'        => 'acorn_work_mosaic',
            'icon'        => 'icon-wpb-images-stack',
            'category'    => __( 'Acorn', 'acorn-site-customizations' ),
            'description' => __( 'Project photos with client names; the hovered tile expands', 'acorn-site-customizations' ),
            'params'      => [
                [
                    'type'        => 'param_group',
                    'heading'     => __( 'Tiles', 'acorn-site-customizations' ),
                    'param_name'  => 'tiles',
                    'description' => __( '4-6 works best. They fill two rows, fewer on top. Use photos of the work in context, not logo cards. Leave empty to show the newest Agency Spotlights in the page\'s industry, one per client.', 'acorn-site-customizations' ),
                    'params'      => [
                        [
                            'type'       => 'attach_image',
                            'heading'    => __( 'Image', 'acorn-site-customizations' ),
                            'param_name' => 'image',
                        ],
                        [
                            'type'        => 'textfield',
                            'heading'     => __( 'Client', 'acorn-site-customizations' ),
                            'param_name'  => 'client',
                            'admin_label' => true,
                        ],
                        [
                            'type'        => 'textfield',
                            'heading'     => __( 'Caption', 'acorn-site-customizations' ),
                            'param_name'  => 'caption',
                            'description' => __( 'What the work is, e.g. In-store program. Shown when the tile expands.', 'acorn-site-customizations' ),
                        ],
                        [
                            'type'        => 'textfield',
                            'heading'     => __( 'Link', 'acorn-site-customizations' ),
                            'param_name'  => 'link',
                            'description' => __( 'Optional, e.g. the Agency Spotlight URL.', 'acorn-site-customizations' ),
                        ],
                    ],
                ],
                [
                    'type'        => 'textfield',
                    'heading'     => __( 'Height (px)', 'acorn-site-customizations' ),
                    'param_name'  => 'height',
                    'value'       => '460',
                    'description' => __( 'Desktop height. Phones use about two thirds of it.', 'acorn-site-customizations' ),
                ],
                [
                    'type'       => 'textfield',
                    'heading'    => __( 'Extra class name', 'acorn-site-customizations' ),
                    'param_name' => 'el_class',
                ],
            ],
        ] );
    }

    /** JotForm form the contact form posts to unless the element sets another. */
    const CONTACT_FORM_ID = '260254778780063';

    /**
     * Contact form in our own markup, posting to JotForm (see the template for the field names).
     */
    public function contact_form_shortcode( $atts ) : string {
        $atts = shortcode_atts( [
            'form_id'  => self::CONTACT_FORM_ID,
            'button'   => __( 'Start the conversation', 'acorn-site-customizations' ),
            'el_class' => '',
        ], $atts, 'acorn_contact_form' );

        return self::render_template_part( 'contact-form', [
            'form_id'  => $atts['form_id'],
            'button'   => $atts['button'] !== '' ? $atts['button'] : __( 'Start the conversation', 'acorn-site-customizations' ),
            'el_class' => $atts['el_class'],
        ] );
    }

    public function map_contact_form() : void {
        if ( ! function_exists( 'vc_map' ) ) {
            return;
        }
        vc_map( [
            'name'        => __( 'Contact Form', 'acorn-site-customizations' ),
            'base'        => 'acorn_contact_form',
            'icon'        => 'icon-wpb-contactform7',
            'category'    => __( 'Acorn', 'acorn-site-customizations' ),
            'description' => __( 'Styled contact form that submits to JotForm', 'acorn-site-customizations' ),
            'params'      => [
                [
                    'type'        => 'textfield',
                    'heading'     => __( 'Button text', 'acorn-site-customizations' ),
                    'param_name'  => 'button',
                    'value'       => __( 'Start the conversation', 'acorn-site-customizations' ),
                    'admin_label' => true,
                ],
                [
                    'type'        => 'textfield',
                    'heading'     => __( 'JotForm form ID', 'acorn-site-customizations' ),
                    'param_name'  => 'form_id',
                    'value'       => self::CONTACT_FORM_ID,
                    'description' => __( 'The form must have the same fields (first/last name, email, phone, company, message).', 'acorn-site-customizations' ),
                ],
                [
                    'type'       => 'textfield',
                    'heading'    => __( 'Extra class name', 'acorn-site-customizations' ),
                    'param_name' => 'el_class',
                ],
            ],
        ] );
    }

    public function map_landing_title() : void {
        if ( ! function_exists( 'vc_map' ) ) {
            return;
        }
        vc_map( [
            'name'                    => __( 'Industry Page Title', 'acorn-site-customizations' ),
            'base'                    => 'acorn_landing_title',
            'icon'                    => 'icon-wpb-ui-custom_heading',
            'category'                => __( 'Acorn', 'acorn-site-customizations' ),
            'description'             => __( 'Category & tag pills + page title', 'acorn-site-customizations' ),
            'show_settings_on_create' => true,
            'params'                  => [
                [
                    'type'        => 'textfield',
                    'heading'     => __( 'Headline', 'acorn-site-customizations' ),
                    'param_name'  => 'headline',
                    'description' => __( 'Optional. Becomes the big heading, with the page title as a small label above it. Empty = the page title is the heading.', 'acorn-site-customizations' ),
                    'admin_label' => true,
                ],
                [
                    'type'        => 'textfield',
                    'heading'     => __( 'Extra class name', 'acorn-site-customizations' ),
                    'param_name'  => 'el_class',
                ],
            ],
        ] );
    }

    /* ------------------------------------------------------------------
     * Agency Spotlight CTA
     * ------------------------------------------------------------------ */

    /**
     * The first published landing page (oldest first) sharing a category with the spotlight.
     * Returns [ 'page' => WP_Post, 'term' => WP_Term (the shared category) ] or null.
     */
    public static function get_spotlight_landing_page( int $post_id ) : ?array {
        $terms = get_the_terms( $post_id, 'category' );
        if ( ! $terms || is_wp_error( $terms ) ) {
            return null;
        }
        $term_ids = array_map( 'intval', wp_list_pluck( $terms, 'term_id' ) );

        $pages = get_posts( [
            'post_type'        => 'acorn_landing_page',
            'post_status'      => 'publish',
            'numberposts'      => 1,
            'orderby'          => 'date',
            'order'            => 'ASC',
            'category__in'     => $term_ids,
            'suppress_filters' => false,
        ] );
        if ( ! $pages ) {
            return null;
        }

        // The landing page's first category that the spotlight also has.
        $term = null;
        foreach ( (array) get_the_terms( $pages[0]->ID, 'category' ) as $page_term ) {
            if ( $page_term instanceof WP_Term && in_array( (int) $page_term->term_id, $term_ids, true ) ) {
                $term = $page_term;
                break;
            }
        }
        return $term ? [ 'page' => $pages[0], 'term' => $term ] : null;
    }

    /**
     * Band after an Agency Spotlight: "One of 12 Food Services projects", a heading, one button to the
     * category's landing page, and photos of other spotlights in that category (not links: one way out).
     * Prints nothing when no landing page shares a category with the spotlight.
     * {category} and {count} in the text are replaced.
     */
    public function spotlight_cta_shortcode( $atts ) : string {
        $atts = shortcode_atts( [
            'eyebrow'  => 'One of {count} {category} projects',
            'heading'  => 'See how we grow {category} brands',
            'button'   => 'Learn More',
            'tiles'    => '3',
            'el_class' => '',
        ], $atts, 'acorn_spotlight_cta' );

        $post_id = (int) get_queried_object_id();
        if ( ! $post_id || get_post_type( $post_id ) !== self::PROJECT_SPOTLIGHTS ) {
            return '';
        }
        $match = self::get_spotlight_landing_page( $post_id );
        if ( ! $match ) {
            return '';
        }
        $term = $match['term'];

        $in_category = [
            'post_type'   => self::PROJECT_SPOTLIGHTS,
            'post_status' => 'publish',
            'tax_query'   => [ [ 'taxonomy' => 'category', 'terms' => [ (int) $term->term_id ], 'include_children' => true ] ],
        ];
        $count = ( new WP_Query( $in_category + [ 'posts_per_page' => 1, 'fields' => 'ids' ] ) )->found_posts;

        $tiles = [];
        $limit = max( 0, min( 3, (int) $atts['tiles'] ) );
        if ( $limit ) {
            $others = get_posts( $in_category + [
                'numberposts'  => $limit,
                'post__not_in' => [ $post_id ],
                'meta_key'     => '_thumbnail_id', // only ones with a photo
            ] );
            foreach ( $others as $other ) {
                $tiles[] = [
                    'image' => get_the_post_thumbnail( $other, 'medium_large', [ 'class' => 'acorn-spotlight-cta__img', 'loading' => 'lazy', 'alt' => '' ] ),
                    'title' => preg_replace( '/^(Project|Agency) Spotlight:\s*/i', '', html_entity_decode( get_the_title( $other ), ENT_QUOTES, 'UTF-8' ) ),
                ];
            }
        }

        $name    = html_entity_decode( $term->name, ENT_QUOTES, 'UTF-8' );
        $replace = [ '{category}' => $name, '{count}' => number_format_i18n( $count ) ];

        return self::render_template_part( 'spotlight-cta', [
            'eyebrow'  => $count > 1 ? strtr( (string) $atts['eyebrow'], $replace ) : '',
            'heading'  => strtr( (string) $atts['heading'], $replace ),
            'button'   => strtr( (string) $atts['button'], $replace ),
            'url'      => get_permalink( $match['page'] ),
            'tiles'    => $tiles,
            'el_class' => $atts['el_class'],
        ] );
    }

    public function map_spotlight_cta() : void {
        if ( ! function_exists( 'vc_map' ) ) {
            return;
        }
        $hint = __( '{category} = the shared category, {count} = its number of Agency Spotlights.', 'acorn-site-customizations' );
        vc_map( [
            'name'        => __( 'Agency Spotlight CTA', 'acorn-site-customizations' ),
            'base'        => 'acorn_spotlight_cta',
            'icon'        => 'icon-wpb-ui-button',
            'category'    => __( 'Acorn', 'acorn-site-customizations' ),
            'description' => __( 'Button to the industry page of the spotlight\'s category; hidden when there is none', 'acorn-site-customizations' ),
            'params'      => [
                [
                    'type'        => 'textfield',
                    'heading'     => __( 'Eyebrow', 'acorn-site-customizations' ),
                    'param_name'  => 'eyebrow',
                    'value'       => 'One of {count} {category} projects',
                    'description' => $hint . ' ' . __( 'Hidden when the spotlight is the only one.', 'acorn-site-customizations' ),
                ],
                [
                    'type'        => 'textfield',
                    'heading'     => __( 'Heading', 'acorn-site-customizations' ),
                    'param_name'  => 'heading',
                    'value'       => 'See how we grow {category} brands',
                    'description' => $hint,
                    'admin_label' => true,
                ],
                [
                    'type'        => 'textfield',
                    'heading'     => __( 'Button text', 'acorn-site-customizations' ),
                    'param_name'  => 'button',
                    'value'       => 'Learn More',
                    'description' => $hint,
                ],
                [
                    'type'        => 'dropdown',
                    'heading'     => __( 'Photos of other spotlights', 'acorn-site-customizations' ),
                    'param_name'  => 'tiles',
                    'value'       => [ '3' => '3', '2' => '2', __( 'None', 'acorn-site-customizations' ) => '0' ],
                    'std'         => '3',
                ],
                [
                    'type'       => 'textfield',
                    'heading'    => __( 'Extra class name', 'acorn-site-customizations' ),
                    'param_name' => 'el_class',
                ],
            ],
        ] );
    }

    public function enqueue_spotlight_styles() : void {
        if ( ! is_singular( self::PROJECT_SPOTLIGHTS ) ) {
            return;
        }
        $file = plugin_dir_path( ACORN_LANDER_FILE ) . 'assets/spotlight-cta.css';
        wp_enqueue_style(
            'acorn-spotlight-cta',
            plugin_dir_url( ACORN_LANDER_FILE ) . 'assets/spotlight-cta.css',
            [ $this->register_tokens() ],
            $this->version . '.' . ( is_readable( $file ) ? filemtime( $file ) : '0' )
        );
    }

    /* ------------------------------------------------------------------
     * Testimonials by industry
     * ------------------------------------------------------------------ */

    const INDUSTRIES   = 'industries';
    const TESTIMONIALS = 'testimonial';

    /**
     * Published testimonials sharing an industry with the given page (sub-industries included).
     *
     * @return array{terms: WP_Term[], posts: WP_Post[]}|null  null: no industry on the page, or no matches.
     */
    public static function get_industry_testimonials( int $post_id, int $limit = 6 ) : ?array {
        $terms = $post_id ? get_the_terms( $post_id, self::INDUSTRIES ) : false;
        if ( ! $terms || is_wp_error( $terms ) ) {
            return null;
        }
        $terms = array_values( $terms );

        $posts = get_posts( [
            'post_type'        => self::TESTIMONIALS,
            'post_status'      => 'publish',
            'numberposts'      => $limit,
            'orderby'          => [ 'menu_order' => 'ASC', 'date' => 'DESC' ],
            'suppress_filters' => false,
            'tax_query'        => [ [
                'taxonomy'         => self::INDUSTRIES,
                'terms'            => wp_list_pluck( $terms, 'term_id' ),
                'include_children' => true,
            ] ],
        ] );

        return $posts ? [ 'terms' => $terms, 'posts' => $posts ] : null;
    }

    /**
     * A photo beside a quote panel; two or more rotate as a slider. The industry comes from the page being viewed, so one
     * Global Section works on every landing page. Prints nothing when that page has no industry or no
     * testimonial matches it. {industry} in the text = the page's first industry.
     */
    public function testimonials_shortcode( $atts ) : string {
        $atts = shortcode_atts( [
            'eyebrow'  => 'Testimonials',
            'heading'  => 'Our clients say it best',
            'limit'    => '6',
            'seconds'  => '4',
            'el_class' => '',
        ], $atts, 'acorn_testimonials' );

        $match = self::get_industry_testimonials( (int) get_queried_object_id(), max( 1, min( 12, (int) $atts['limit'] ) ) );
        if ( ! $match ) {
            return '';
        }

        // Photo: the testimonial's own featured image, else the page's (one industry photo for every quote),
        // else the photo of the spotlight it links to.
        $page_photo = get_queried_object_id();
        $image      = fn( $id, $size, $class ) => $id ? get_the_post_thumbnail( $id, $size, [ 'class' => $class, 'loading' => 'lazy', 'alt' => '' ] ) : '';

        // The photo is cropped to a tall frame, but browsers pick a srcset file by width alone and would take one too
        // small to fill it. So: no srcset, always the large file.
        $photo = fn( $id ) => preg_replace( '/\s(?:srcset|sizes)="[^"]*"/', '', $image( $id, 'large', 'acorn-testimonials__img' ) );

        $items = [];
        foreach ( $match['posts'] as $post ) {
            $spotlight = (int) get_post_meta( $post->ID, 'acorn_testimonial_spotlight', true );
            $spotlight = $spotlight && get_post_type( $spotlight ) === self::PROJECT_SPOTLIGHTS && get_post_status( $spotlight ) === 'publish' ? $spotlight : 0;
            // A short version in Excerpt wins. Builder tags are dropped but the text inside them is kept.
            $quote = has_excerpt( $post ) ? $post->post_excerpt : $post->post_content;
            $quote = trim( wp_strip_all_tags( preg_replace( '/\[\/?[a-z][^\]]*\]/i', '', $quote ) ) );
            $quote = trim( $quote, "\"\u{201C}\u{201D} \n\r\t" ); // the template adds the quote mark
            if ( $quote === '' ) {
                continue;
            }
            $items[] = [
                'name'    => html_entity_decode( get_the_title( $post ), ENT_QUOTES, 'UTF-8' ),
                'role'    => trim( (string) get_post_meta( $post->ID, 'acorn_testimonial_role', true ) ),
                'company' => trim( (string) get_post_meta( $post->ID, 'acorn_testimonial_company', true ) ),
                'quote'   => $quote,
                'link'    => $spotlight ? (string) get_permalink( $spotlight ) : '',
                'photo'   => $photo( $post->ID ) ?: $photo( $page_photo ) ?: $photo( $spotlight ),
            ];
        }
        if ( ! $items ) {
            return '';
        }

        wp_enqueue_style( 'acorn-testimonials' ); // already in the head on landing pages
        if ( count( $items ) > 1 ) {
            $js = plugin_dir_path( ACORN_LANDER_FILE ) . 'assets/testimonials.js';
            wp_enqueue_script( 'acorn-testimonials', plugins_url( 'assets/testimonials.js', ACORN_LANDER_FILE ), [], file_exists( $js ) ? (string) filemtime( $js ) : null, true );
        }

        $replace = [ '{industry}' => html_entity_decode( $match['terms'][0]->name, ENT_QUOTES, 'UTF-8' ) ];
        return self::render_template_part( 'testimonials', [
            'eyebrow'  => strtr( trim( (string) $atts['eyebrow'] ), $replace ),
            'heading'  => strtr( trim( (string) $atts['heading'] ), $replace ),
            'items'    => $items,
            'seconds'  => max( 0, min( 60, (int) $atts['seconds'] ) ),
            'el_class' => $atts['el_class'],
        ] );
    }

    public function map_testimonials() : void {
        if ( ! function_exists( 'vc_map' ) ) {
            return;
        }
        $hint = __( '{industry} = the first industry of the page being viewed.', 'acorn-site-customizations' );
        vc_map( [
            'name'        => __( 'Industry Testimonials', 'acorn-site-customizations' ),
            'base'        => 'acorn_testimonials',
            'icon'        => 'icon-wpb-ui-custom_heading',
            'category'    => __( 'Acorn', 'acorn-site-customizations' ),
            'description' => __( 'Testimonials in the page\'s industry; hidden when there are none', 'acorn-site-customizations' ),
            'params'      => [
                [
                    'type'       => 'textfield',
                    'heading'    => __( 'Eyebrow', 'acorn-site-customizations' ),
                    'param_name' => 'eyebrow',
                    'value'      => 'Testimonials',
                ],
                [
                    'type'        => 'textfield',
                    'heading'     => __( 'Heading', 'acorn-site-customizations' ),
                    'param_name'  => 'heading',
                    'value'       => 'Our clients say it best',
                    'description' => $hint,
                    'admin_label' => true,
                ],
                [
                    'type'        => 'textfield',
                    'heading'     => __( 'Maximum testimonials', 'acorn-site-customizations' ),
                    'param_name'  => 'limit',
                    'value'       => '6',
                    'description' => __( '1 to 12.', 'acorn-site-customizations' ),
                ],
                [
                    'type'        => 'textfield',
                    'heading'     => __( 'Seconds per testimonial', 'acorn-site-customizations' ),
                    'param_name'  => 'seconds',
                    'value'       => '4',
                    'description' => __( 'How long each one shows before the next slides in. 0 = no automatic rotation.', 'acorn-site-customizations' ),
                ],
                [
                    'type'       => 'textfield',
                    'heading'    => __( 'Extra class name', 'acorn-site-customizations' ),
                    'param_name' => 'el_class',
                ],
            ],
        ] );
    }

    /** Registered everywhere (the shortcode enqueues it where used); in the head on landing pages. */
    public function enqueue_testimonials_styles() : void {
        $file = plugin_dir_path( ACORN_LANDER_FILE ) . 'assets/testimonials.css';
        wp_register_style(
            'acorn-testimonials',
            plugin_dir_url( ACORN_LANDER_FILE ) . 'assets/testimonials.css',
            [ $this->register_tokens() ],
            $this->version . '.' . ( is_readable( $file ) ? filemtime( $file ) : '0' )
        );
        if ( is_singular( 'acorn_landing_page' ) ) {
            wp_enqueue_style( 'acorn-testimonials' );
        }
    }

    /** The design tokens every Acorn stylesheet uses (assets/tokens.css). Returns the handle to depend on. */
    private function register_tokens() : string {
        $file = plugin_dir_path( ACORN_LANDER_FILE ) . 'assets/tokens.css';
        wp_register_style( 'acorn-tokens', plugin_dir_url( ACORN_LANDER_FILE ) . 'assets/tokens.css', [], $this->version . '.' . ( is_readable( $file ) ? filemtime( $file ) : '0' ) );
        return 'acorn-tokens';
    }

    public function enqueue_landing_styles() : void {
        if ( ! is_singular( 'acorn_landing_page' ) ) {
            return;
        }
        $file = plugin_dir_path( ACORN_LANDER_FILE ) . 'assets/landing.css';
        wp_enqueue_style(
            'acorn-site-customizations',
            plugin_dir_url( ACORN_LANDER_FILE ) . 'assets/landing.css',
            [ $this->register_tokens() ],
            $this->version . '.' . ( is_readable( $file ) ? filemtime( $file ) : '0' ) // bust cache on edit
        );
    }

    /**
     * Use the plugin's templates/single-{post_type}.php for our post types when it exists.
     * A theme's own single-{post_type}.php still wins.
     */
    public function single_template( $template ) {
        if ( ! is_singular( wp_list_pluck( $this->post_types, 'slug' ) ) ) {
            return $template;
        }
        $post_type = get_post_type( get_queried_object_id() );
        if ( locate_template( [ 'single-' . $post_type . '.php' ] ) ) {
            return $template;
        }
        $ours = plugin_dir_path( ACORN_LANDER_FILE ) . 'templates/single-' . $post_type . '.php';
        return is_readable( $ours ) ? $ours : $template;
    }

    /* ------------------------------------------------------------------
     * Agency Spotlights
     * ------------------------------------------------------------------ */

    const PROJECT_SPOTLIGHTS = 'marketing-spotlight';

    /** Default button text; {category} = the landing page's first category name. */
    const SPOTLIGHTS_BUTTON_TEXT = '{category} Agency Spotlights';

    /**
     * Agency Spotlights archive filtered to any of the given categories:
     * /agency-spotlights/?category_name=a,b
     * (WordPress treats the comma as OR; parent terms include their children.)
     * No terms: the unfiltered archive.
     *
     * @param WP_Term[] $terms
     */
    public static function get_project_spotlights_url( array $terms = [] ) : string {
        $archive = get_post_type_archive_link( self::PROJECT_SPOTLIGHTS );
        $slugs   = array_filter( wp_list_pluck( $terms, 'slug' ) );
        if ( ! $archive || ! $slugs ) {
            return (string) $archive;
        }
        return add_query_arg( 'category_name', implode( ',', array_map( 'rawurlencode', $slugs ) ), $archive );
    }

    /**
     * A post's categories and the Agency Spotlights archive filtered to them (any of them,
     * sub-categories included). Shared by the "{category} Agency Spotlights" button and the
     * landing page title pill.
     *
     * @return array{terms: WP_Term[], url: string}|null  null: no categories. url '': no published
     *                                                    Agency Spotlight in any of them.
     */
    public static function get_category_spotlights( int $post_id ) : ?array {
        $terms = get_the_terms( $post_id, 'category' );
        if ( ! $terms || is_wp_error( $terms ) ) {
            return null;
        }
        $terms = array_values( $terms );

        $has_spotlights = get_posts( [
            'post_type'   => self::PROJECT_SPOTLIGHTS,
            'post_status' => 'publish',
            'numberposts' => 1,
            'fields'      => 'ids',
            'tax_query'   => [ [
                'taxonomy'         => 'category',
                'terms'            => wp_list_pluck( $terms, 'term_id' ),
                'include_children' => true,
            ] ],
        ] );

        return [
            'terms' => $terms,
            'url'   => $has_spotlights ? self::get_project_spotlights_url( $terms ) : '',
        ];
    }

    /**
     * /project-spotlights/… and /project-spotlight/… (the addresses before "Agency Spotlights") -> the new ones.
     * Spotlights that were blog posts lived at /<slug>/. WordPress guesses those itself, but can pick something else
     * with the same slug (a portfolio item), so an exact match is sent on here first.
     * Only when nothing is there: a page still at the old address keeps working.
     */
    public function redirect_old_spotlight_urls() : void {
        if ( ! is_404() ) {
            return;
        }
        $path = '/' . ltrim( substr( (string) wp_parse_url( $_SERVER['REQUEST_URI'] ?? '', PHP_URL_PATH ), strlen( (string) wp_parse_url( home_url(), PHP_URL_PATH ) ) ), '/' );
        if ( ! preg_match( '#^/project-spotlight(s?)(/.*)?$#', $path, $m ) ) {
            $post = preg_match( '#^/([^/]+)/?$#', $path, $m ) ? get_page_by_path( $m[1], OBJECT, self::PROJECT_SPOTLIGHTS ) : null;
            if ( ! $post || $post->post_status !== 'publish' ) {
                return;
            }
            $query = (string) wp_parse_url( $_SERVER['REQUEST_URI'], PHP_URL_QUERY );
            wp_safe_redirect( get_permalink( $post ) . ( $query !== '' ? '?' . $query : '' ), 301 );
            exit;
        }
        $slug = trim( $m[2] ?? '', '/' );
        if ( $m[1] === '' && ( $slug === '' || ! get_page_by_path( $slug, OBJECT, self::PROJECT_SPOTLIGHTS ) ) ) {
            return; // no such spotlight: a normal 404
        }
        $query = (string) wp_parse_url( $_SERVER['REQUEST_URI'], PHP_URL_QUERY );
        wp_safe_redirect( home_url( '/agency-spotlight' . $m[1] . ( $m[2] ?? '/' ) ) . ( $query !== '' ? '?' . $query : '' ), 301 );
        exit;
    }

    /**
     * Category and tag archives only query 'post' by default; add Agency Spotlights so a
     * category such as "Branding" still lists the spotlights filed under it.
     */
    /** Set while the category archive's title is being buffered. */
    private $category_title_url = '';

    /** Term meta: the page a category's archive title links to. 0/empty = automatic, -1 = no link. */
    const CATEGORY_PAGE_META = 'acorn_linked_page';

    /**
     * Where the category archive's H1 links: the category's "Linked page" if set (and published),
     * otherwise the published page with the same slug (any parent; lowest menu order wins). '' = no link.
     */
    public static function get_category_page_url() : string {
        if ( ! is_category() ) {
            return '';
        }
        $term = get_queried_object();
        if ( ! $term instanceof WP_Term ) {
            return '';
        }
        $linked = (int) get_term_meta( $term->term_id, self::CATEGORY_PAGE_META, true );
        if ( $linked === -1 ) {
            return '';
        }
        if ( $linked > 0 && get_post_status( $linked ) === 'publish' ) {
            return (string) get_permalink( $linked );
        }
        $pages = get_posts( [
            'post_type'        => 'page',
            'post_status'      => 'publish',
            'name'             => $term->slug,
            'numberposts'      => 1,
            'orderby'          => 'menu_order',
            'order'            => 'ASC',
            'suppress_filters' => false,
        ] );
        return $pages ? (string) get_permalink( $pages[0] ) : '';
    }

    public function start_category_title_link() : void {
        $this->category_title_url = self::get_category_page_url();
        if ( $this->category_title_url ) {
            ob_start();
        }
    }

    public function end_category_title_link() : void {
        if ( ! $this->category_title_url ) {
            return;
        }
        $html = (string) ob_get_clean();
        $url  = $this->category_title_url;
        $this->category_title_url = '';

        $arrow = '<svg class="acorn-archive-title-link__arrow" width="0.5em" height="0.5em" viewBox="0 0 16 16" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true" focusable="false"><path d="M3 8h10M9 4l4 4-4 4"/></svg>';
        echo preg_replace_callback(
            '#<h1([^>]*)>(.*?)</h1>#s',
            function ( $m ) use ( $url, $arrow ) {
                return '<h1' . $m[1] . '><a class="acorn-archive-title-link" href="' . esc_url( $url ) . '">' . $m[2] . $arrow . '</a></h1>';
            },
            $html,
            1
        ); // phpcs:ignore WordPress.Security.EscapeOutput -- theme markup, link url escaped
    }

    public function register_category_linked_page_meta() : void {
        register_term_meta( 'category', self::CATEGORY_PAGE_META, [
            'type'              => 'integer',
            'single'            => true,
            'sanitize_callback' => function ( $value ) { return max( -1, (int) $value ); },
            'show_in_rest'      => true,
        ] );
    }

    /** The page dropdown: Automatic (same slug), No link, then every published page. */
    private function category_linked_page_dropdown( int $selected ) : string {
        $html = wp_dropdown_pages( [
            'name'              => self::CATEGORY_PAGE_META,
            'id'                => 'acorn-linked-page',
            'selected'          => max( 0, $selected ),
            'show_option_none'  => __( 'Automatic: the page with the same slug', 'acorn-site-customizations' ),
            'option_none_value' => '0',
            'post_status'       => 'publish',
            'echo'              => false,
        ] );
        // "No link" right after "Automatic".
        $none = '<option value="-1"' . selected( $selected, -1, false ) . '>' . esc_html__( 'No link', 'acorn-site-customizations' ) . '</option>';
        return preg_replace( '#(<option[^>]*value="0"[^>]*>.*?</option>)#s', '$1' . $none, $html, 1 );
    }

    private function category_linked_page_help() : string {
        return esc_html__( 'The category archive\'s title links to this page, e.g. a Services page. Automatic uses the page whose slug matches the category\'s, if there is one.', 'acorn-site-customizations' );
    }

    public function category_linked_page_add_field() : void {
        wp_nonce_field( 'acorn_linked_page', 'acorn_linked_page_nonce' );
        ?>
        <div class="form-field term-acorn-linked-page-wrap">
            <label for="acorn-linked-page"><?php esc_html_e( 'Linked page', 'acorn-site-customizations' ); ?></label>
            <?php echo $this->category_linked_page_dropdown( 0 ); // phpcs:ignore WordPress.Security.EscapeOutput ?>
            <p><?php echo $this->category_linked_page_help(); // phpcs:ignore WordPress.Security.EscapeOutput ?></p>
        </div>
        <?php
    }

    public function category_linked_page_edit_field( $term ) : void {
        $selected = (int) get_term_meta( $term->term_id, self::CATEGORY_PAGE_META, true );
        ?>
        <tr class="form-field term-acorn-linked-page-wrap">
            <th scope="row"><label for="acorn-linked-page"><?php esc_html_e( 'Linked page', 'acorn-site-customizations' ); ?></label></th>
            <td>
                <?php wp_nonce_field( 'acorn_linked_page', 'acorn_linked_page_nonce' ); ?>
                <?php echo $this->category_linked_page_dropdown( $selected ); // phpcs:ignore WordPress.Security.EscapeOutput ?>
                <p class="description"><?php echo $this->category_linked_page_help(); // phpcs:ignore WordPress.Security.EscapeOutput ?></p>
            </td>
        </tr>
        <?php
    }

    public function save_category_linked_page( int $term_id ) : void {
        if ( ! isset( $_POST['acorn_linked_page_nonce'], $_POST[ self::CATEGORY_PAGE_META ] )
            || ! wp_verify_nonce( sanitize_key( wp_unslash( $_POST['acorn_linked_page_nonce'] ) ), 'acorn_linked_page' )
            || ! current_user_can( 'manage_categories' ) ) {
            return;
        }
        $value = max( -1, (int) wp_unslash( $_POST[ self::CATEGORY_PAGE_META ] ) );
        if ( $value === 0 ) {
            delete_term_meta( $term_id, self::CATEGORY_PAGE_META );
        } else {
            update_term_meta( $term_id, self::CATEGORY_PAGE_META, $value );
        }
    }

    public function enqueue_category_title_link_style() : void {
        if ( ! is_category() ) {
            return;
        }
        wp_register_style( 'acorn-archive-title-link', false, [], $this->version );
        wp_enqueue_style( 'acorn-archive-title-link' );
        wp_add_inline_style( 'acorn-archive-title-link', '
            .acorn-archive-title-link { color: inherit !important; text-decoration: none; display: inline-flex; align-items: center; gap: 0.25em; }
            .acorn-archive-title-link:hover, .acorn-archive-title-link:focus-visible { text-decoration: underline; text-decoration-thickness: 2px; text-underline-offset: 0.12em; }
            .acorn-archive-title-link__arrow { flex: none; transition: transform 200ms ease; }
            .acorn-archive-title-link:hover .acorn-archive-title-link__arrow { transform: translateX(0.12em); }
            @media (prefers-reduced-motion: reduce) { .acorn-archive-title-link__arrow { transition: none; } }
        ' );
    }

    public function include_spotlights_in_term_archives( WP_Query $query ) : void {
        if ( is_admin() || ! $query->is_main_query() || ! ( $query->is_category() || $query->is_tag() ) ) {
            return;
        }
        $types = $query->get( 'post_type' );
        if ( empty( $types ) ) {
            $types = [ 'post' ];
        }
        $types   = (array) $types;
        $types[] = self::PROJECT_SPOTLIGHTS;
        $query->set( 'post_type', array_values( array_unique( $types ) ) );
    }

    /**
     * Spotlights used to be blog posts, and the service pages, the Project Spotlights page and "related posts" still
     * list them by category with Salient's post elements. Any list of blog posts on a page (and the blog's RSS feed)
     * also gets the spotlights that match its other settings. Admin, REST, cron and WP-CLI queries are left alone.
     */
    public function include_spotlights_in_post_lists( WP_Query $query ) : void {
        if ( $query->is_main_query() ) {
            if ( ! is_admin() && $query->is_feed() && ! $query->is_comment_feed() && ! $query->is_singular() && ! $query->is_archive() && ! $query->is_search() && ! $query->get( 'post_type' ) ) {
                $query->set( 'post_type', [ 'post', self::PROJECT_SPOTLIGHTS ] );
            }
            return;
        }
        // phpcs:ignore WordPress.Security.NonceVerification -- only compared; Salient's "load more" checks its own nonce.
        $load_more = wp_doing_ajax() && ( $_REQUEST['action'] ?? '' ) === 'nectar_get_post_grid_segment';
        if ( ! $load_more && ( is_admin() || ! did_action( 'template_redirect' ) || get_query_var( 'sitemap' ) ) ) {
            return;
        }
        if ( in_array( $query->get( 'post_type' ), [ 'post', [ 'post' ] ], true ) ) {
            $query->set( 'post_type', [ 'post', self::PROJECT_SPOTLIGHTS ] );
        }
    }

    /* ------------------------------------------------------------------
     * "{category} Agency Spotlights" button
     * ------------------------------------------------------------------ */

    /**
     * Salient Legacy Button ([nectar_btn], what the rest of the site uses) linking to the Project
     * Spotlights in any of this page's categories. All Salient button options pass straight through; url is ours.
     * Outputs nothing if the page has no category or none of its categories has a published Agency Spotlight.
     */
    public function project_spotlights_button_shortcode( $atts ) : string {
        if ( ! shortcode_exists( 'nectar_btn' ) ) {
            return '';
        }

        $spotlights = self::get_category_spotlights( get_queried_object_id() );
        if ( ! $spotlights ) {
            return '';
        }
        $terms = $spotlights['terms'];

        // No matching Agency Spotlights: render nothing. The one exception is WPBakery's
        // front-end editor, where an empty element couldn't be selected or edited.
        $in_page_editor = function_exists( 'vc_is_page_editable' ) && vc_is_page_editable();
        if ( ! $spotlights['url'] && ! $in_page_editor ) {
            return '';
        }

        $atts         = is_array( $atts ) ? $atts : [];
        // {category} = the page's first category (as WordPress lists them: alphabetical), e.g. "B2B Agency Spotlights".
        $text         = $atts['text'] ?? self::SPOTLIGHTS_BUTTON_TEXT;
        $atts['text'] = trim( str_replace( '{category}', reset( $terms )->name, $text ) );
        $atts['url']  = $spotlights['url'] ?: self::get_project_spotlights_url( $terms );

        // Default icon: the plugin's rocket, unless the editor chose another, turned it off or picked a Salient icon.
        $icon = sanitize_key( $atts['acorn_icon'] ?? 'rocket' );
        if ( $icon === 'none' || ! empty( $atts['icon_family'] ) && $atts['icon_family'] !== 'none' ) {
            $icon = '';
        }
        unset( $atts['acorn_icon'] );

        $pairs = '';
        foreach ( $atts as $key => $value ) {
            $pairs .= sprintf( ' %s="%s"', sanitize_key( $key ), str_replace( [ '"', '[', ']' ], '', (string) $value ) );
        }
        $html = do_shortcode( '[nectar_btn' . $pairs . ']' );

        return $icon ? self::add_button_svg_icon( $html, $icon ) : $html;
    }

    /**
     * Put one of the plugin's SVG icons (assets/icons/{name}.svg) into a Salient button,
     * where Salient puts its own <i> icon, and mark the button has-icon.
     */
    public static function add_button_svg_icon( string $html, string $name ) : string {
        $file = plugin_dir_path( ACORN_LANDER_FILE ) . 'assets/icons/' . sanitize_file_name( $name ) . '.svg';
        if ( ! is_readable( $file ) || strpos( $html, '</a>' ) === false ) {
            return $html;
        }
        $svg = str_replace( '<svg ', '<svg aria-hidden="true" focusable="false" ', trim( (string) file_get_contents( $file ) ) ); // phpcs:ignore WordPress.WP.AlternativeFunctions
        $i   = '<i class="acorn-svg-icon acorn-svg-icon--' . esc_attr( $name ) . '">' . $svg . '</i>';

        $html = preg_replace( '/class="nectar-button /', 'class="nectar-button has-icon ', $html, 1 );
        $pos  = strrpos( $html, '</a>' );
        return substr( $html, 0, $pos ) . $i . substr( $html, $pos );
    }

    /**
     * WPBakery element: Salient's Legacy Button settings, minus the URL field.
     */
    public function map_project_spotlights_button() : void {
        if ( ! function_exists( 'vc_lean_map' ) || ! defined( 'SALIENT_CORE_ROOT_DIR_PATH' ) ) {
            return;
        }
        $salient_map = SALIENT_CORE_ROOT_DIR_PATH . 'includes/nectar_maps/nectar_btn.php';
        if ( ! is_readable( $salient_map ) ) {
            return;
        }

        vc_lean_map( 'acorn_project_spotlights_button', function () use ( $salient_map ) {
            $map    = include $salient_map;
            $params = [];
            foreach ( $map['params'] as $param ) {
                if ( $param['param_name'] === 'url' ) {
                    continue;
                }
                if ( $param['param_name'] === 'text' ) {
                    $param['value']       = self::SPOTLIGHTS_BUTTON_TEXT;
                    $param['description'] = __( '{category} is replaced with the page\'s first category name.', 'acorn-site-customizations' );
                }
                $params[] = $param;
                if ( $param['param_name'] === 'text' ) {
                    $params[] = [
                        'type'        => 'dropdown',
                        'heading'     => __( 'Acorn icon', 'acorn-site-customizations' ),
                        'param_name'  => 'acorn_icon',
                        'value'       => [
                            __( 'Rocket', 'acorn-site-customizations' )       => 'rocket',
                            __( 'Space helmet', 'acorn-site-customizations' ) => 'space-helmet',
                            __( 'None', 'acorn-site-customizations' )         => 'none',
                        ],
                        'std'         => 'rocket',
                        'description' => __( 'Ignored if a Salient icon is chosen under Icon.', 'acorn-site-customizations' ),
                    ];
                }
            }
            return [
                'name'        => __( 'Agency Spotlights Button', 'acorn-site-customizations' ),
                'base'        => 'acorn_project_spotlights_button',
                'icon'        => $map['icon'] ?? 'icon-wpb-btn',
                'category'    => __( 'Acorn', 'acorn-site-customizations' ),
                'description' => __( 'Links to Agency Spotlights in this page\'s categories', 'acorn-site-customizations' ),
                'params'      => $params,
            ];
        } );
    }

    /**
     * On any post type archive with a matching "{post-type}-archive" Global Section, render that
     * section instead of Salient's blog loop. A theme's own archive-{post_type}.php still wins.
     * No matching section: nothing changes.
     */
    public function archive_template( $template ) {
        // Filtered views (e.g. /agency-spotlights/?category_name=x) use Salient's normal loop, which respects the
        // filter; a Global Section's Post Grid runs its own query and would show everything.
        if ( ! is_post_type_archive() || is_tax() || is_category() || is_tag() ) {
            return $template;
        }

        // The archive's post type from the query, not get_post_type() (that's the first post's type, empty on an empty archive).
        $post_type = get_query_var( 'post_type' );
        $post_type = is_array( $post_type ) ? (string) reset( $post_type ) : (string) $post_type;
        if ( $post_type === '' || locate_template( [ 'archive-' . $post_type . '.php' ] ) ) {
            return $template;
        }

        $section_id = Acorn_Templates::sections( $post_type, 'archive' )[ Acorn_Templates::name( $post_type, 'archive' ) ] ?? 0;
        $ours       = plugin_dir_path( ACORN_LANDER_FILE ) . 'templates/archive-global-sections.php';
        if ( ! $section_id || ! file_exists( $ours ) ) {
            return $template;
        }

        set_query_var( 'acorn_archive_section_id', $section_id );
        return $ours;
    }

    public function register_post_types() : void {
        foreach ( $this->post_types as $config ) {
            $args = $config;
            unset( $args['slug'], $args['meta'] );
            register_post_type( $config['slug'], $args );
        }
    }

    public function register_taxonomies() : void {
        foreach ( $this->taxonomies as $config ) {
            $args = $config;
            unset( $args['slug'], $args['object_type'], $args['default_terms'] );
            register_taxonomy( $config['slug'], $config['object_type'], $args );
        }
    }

    /**
     * Turn the WPBakery (Salient) editor on for all our post types that have an editor.
     *
     * WPBakery's own setting (WPBakery > Role Manager > Post types) is a list per role in the database, so new
     * post types start switched off and a database pull undoes it. A role whose Post types setting is
     * "Disabled" still doesn't get the builder, and the rest of the Role Manager applies as usual.
     */
    public function allow_wpbakery( $valid, $type ) {
        if ( $valid !== null || ! in_array( $type, array_column( $this->post_types, 'slug' ), true ) || ! post_type_supports( $type, 'editor' ) ) {
            return $valid;
        }
        $caps = wp_get_current_user()->allcaps;
        return ( $caps['vc_access_rules_post_types'] ?? null ) === false ? false : true;
    }

    /**
     * Nobody can delete a taxonomy's 'default_terms' (wp-admin, bulk delete or REST): they would be created again,
     * but without their posts. Renaming them is fine.
     */
    public function protect_default_terms( $caps, $cap, $user_id, $args ) {
        if ( $cap !== 'delete_term' || empty( $args[0] ) ) {
            return $caps;
        }
        $term = get_term( (int) $args[0] );
        if ( $term instanceof WP_Term ) {
            foreach ( $this->taxonomies as $config ) {
                if ( $config['slug'] === $term->taxonomy && isset( $config['default_terms'][ $term->slug ] ) ) {
                    return [ 'do_not_allow' ];
                }
            }
        }
        return $caps;
    }

    /**
     * Register each field as post meta so it is sanitized however it is saved.
     */
    public function register_meta() : void {
        foreach ( $this->post_types as $config ) {
            foreach ( $this->get_fields( $config['slug'] ) as $key => $field ) {
                register_post_meta( $config['slug'], $key, [
                    'type'              => $this->get_meta_type( $field ),
                    'single'            => true,
                    'show_in_rest'      => true,
                    'sanitize_callback' => function ( $value ) use ( $field ) {
                        return $this->sanitize_field( $field, $value );
                    },
                    'auth_callback'     => function ( $allowed, $meta_key, $post_id ) {
                        return current_user_can( 'edit_post', $post_id );
                    },
                ] );
            }
        }
    }

    /**
     * Flush rewrite rules once whenever the registered post types / taxonomies change.
     */
    public function maybe_flush_rewrite_rules() : void {
        $signature = md5( wp_json_encode( [
            $this->version,
            array_map( fn( $c ) => [ $c['slug'], $c['rewrite'] ?? null, $c['has_archive'] ?? null ], $this->post_types ),
            array_map( fn( $c ) => [ $c['slug'], $c['rewrite'] ?? null ], $this->taxonomies ),
        ] ) );

        if ( get_option( self::REWRITE_OPTION ) !== $signature ) {
            flush_rewrite_rules( false );
            update_option( self::REWRITE_OPTION, $signature );
        }
    }

    /**
     * Field definitions for a post type, from its 'meta' config.
     */
    protected function get_fields( string $post_type ) : array {
        foreach ( $this->post_types as $config ) {
            if ( $config['slug'] === $post_type ) {
                return $config['meta'] ?? [];
            }
        }
        return [];
    }

    protected function get_meta_type( array $field ) : string {
        switch ( $field['type'] ) {
            case 'pdf':
            case 'image':
            case 'spotlight':
                return 'integer'; // attachment / post ID
            default:
                return 'string';
        }
    }

    public function sanitize_field( array $field, $value ) {
        switch ( $field['type'] ) {
            case 'pdf':
                $id = absint( $value );
                return ( $id && get_post_mime_type( $id ) === 'application/pdf' ) ? $id : 0;
            case 'image':
                $id = absint( $value );
                return ( $id && wp_attachment_is_image( $id ) ) ? $id : 0;
            case 'spotlight':
                $id = absint( $value );
                return get_post_type( $id ) === self::PROJECT_SPOTLIGHTS ? $id : 0;
            default:
                return sanitize_text_field( (string) $value );
        }
    }
}
