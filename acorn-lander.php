<?php
/**
 * Plugin Name: Acorn Customizations
 * Description: Site Customizations for Acorn Marketing, Inc.
 * Author: Acorn Marketing
 * Author URI: https://acornmktg.com
 * Version: 1.0.0
 * Domain Path: /languages
 *
 * Acorn Customizations - post types, landing pages and WPBakery elements for acornmktg.com
 *
 * @link https://acornmktg.com
 * @license http://www.gnu.org/licenses/gpl-3.0.html GPL v3 or later
 * @package acorn-site-customizations
 *
 * Base Class: Acorn_Lander
 */
if ( ! defined( 'ABSPATH' ) ) {
	exit; // if accessed directly
}

define( 'ACORN_LANDER_FILE', __FILE__ );

// Boot on init (priority 0), not plugins_loaded: the labels use __(), and WP 6.7+ warns if translations load before init.
// Registration hooks added here still run later on this same init (priority 10+).
add_action( 'init', array( 'Acorn_Lander', 'get_instance' ), 0 );

class Acorn_Lander {
    /**
     * The single instance of the class.
     *
     * @var Acorn_Lander
     */
    protected static $_instance = null;
    public $version = '1.0.0';

    /** Admin menu parent: the Industry Pages list, so the top-level item opens it. */
    const ADMIN_MENU = 'edit.php?post_type=acorn_landing_page';
    public $loaded = null;
    protected $post_types_to_register = [];
    protected $taxonomies_to_register = [];

    /**
     * Main Acorn_Lander Instance.
     *
     * Ensures only one instance of Acorn_Lander is loaded or can be loaded.
     *
     * @return Acorn_Lander - Main instance.
     */
    public static function get_instance() : Acorn_Lander
    {
        if ( is_null( self::$_instance ) ) {
            self::$_instance = new self();
        }
        return self::$_instance;
    }

    /**
     * Constructor.
     */
    private function __construct() {

        $this->post_types_to_register = $this->get_post_types_to_register();
        $this->taxonomies_to_register = $this->get_taxonomies_to_register();
        $this->load_libraries();

        if( defined( 'WP_DEBUG' ) && WP_DEBUG ) {
            if( $this->loaded !== true ) {
                error_log( 'Acorn_Lander Error: ' . $this->loaded );
            }
        }
    }

    /**
     * Load required libraries.
     *
     * The admin subclass (custom fields engine) is only loaded in wp-admin;
     * the front end only gets the base registration class.
     */
    private function load_libraries() {
        /* Templating happens in Salient with post type and global areas */
        /* The object of this plugin is to never crash, catch errors here and deregister post types */
        try {
            require_once plugin_dir_path( __FILE__ ) . 'lib/plugin-functions.php';

            if ( is_admin() ) {
                require_once plugin_dir_path( __FILE__ ) . 'lib/class-acorn-lander-admin.php';
                Acorn_Lander_Admin::run( $this->post_types_to_register, $this->taxonomies_to_register, $this->version );
            } else {
                Acorn_Lander_Functions::run( $this->post_types_to_register, $this->taxonomies_to_register, $this->version );
            }

            // Headers, footers and sections placed by the names of Global Sections.
            require_once plugin_dir_path( __FILE__ ) . 'lib/class-acorn-templates.php';
            Acorn_Templates::run( array_column( $this->post_types_to_register, 'slug' ) );

            // Global Sections kept as files, so a database pull can't lose them.
            require_once plugin_dir_path( __FILE__ ) . 'lib/class-acorn-template-files.php';
            Acorn_Template_Files::run();

            if ( is_admin() ) {
                require_once plugin_dir_path( __FILE__ ) . 'lib/class-acorn-template-admin.php';
                Acorn_Template_Admin::run();
            }

            $this->loaded = true;

        } catch ( Throwable $e ) {

            //CLEANUP: make sure the post types and taxonomies are deregistered - plugin is down.
            add_action( 'init', function() {
                foreach ( $this->taxonomies_to_register as $taxonomy ) {
                    if ( taxonomy_exists( $taxonomy['slug'] ) ) {
                        unregister_taxonomy( $taxonomy['slug'] );
                    }
                }
                foreach ( $this->post_types_to_register as $post_type ) {
                    if ( post_type_exists( $post_type['slug'] ) ) {
                        unregister_post_type( $post_type['slug'] );
                    }
                }
            }, 99 );

            $this->loaded = $e->getMessage();
        }
    }

    /**
     * Define the post types to register.
     *
     * 'slug' is the post type key; 'meta' defines custom fields (admin meta box + registered post meta).
     * Everything else is passed straight to register_post_type().
     *
     * @return array
     */
    private function get_post_types_to_register() : array
    {
        return [
            [
                'slug' => 'acorn_landing_page',
                'labels' => [
                    'name' => __('Industry Pages', 'acorn-site-customizations'),
                    'singular_name' => __('Industry Page', 'acorn-site-customizations'),
                    'add_new_item' => __('Add New Industry Page', 'acorn-site-customizations'),
                    'edit_item' => __('Edit Industry Page', 'acorn-site-customizations'),
                    'new_item' => __('New Industry Page', 'acorn-site-customizations'),
                    'view_item' => __('View Industry Page', 'acorn-site-customizations'),
                    'search_items' => __('Search Industry Pages', 'acorn-site-customizations'),
                    'not_found' => __('No Industry Pages found', 'acorn-site-customizations'),
                    'all_items' => __('Industry Pages', 'acorn-site-customizations'),
                ],
                'public' => true,
                'show_in_menu' => Acorn_Lander::ADMIN_MENU,
                'has_archive' => false,
                'rewrite' => ['slug' => 'landing-page'],
                'supports' => ['title', 'editor', 'thumbnail'],
                // Categories pick which Project Spotlights the page's button links to.
                'taxonomies' => ['post_tag', 'category'],
            ],
            [
                // Formerly blog posts in the "Project Spotlight" category. Index (archive) at /project-spotlights/.
                'slug' => 'marketing-spotlight',
                'labels' => [
                    'name' => __('Marketing Spotlights', 'acorn-site-customizations'),
                    'singular_name' => __('Project Spotlight', 'acorn-site-customizations'),
                    'add_new_item' => __('Add New Project Spotlight', 'acorn-site-customizations'),
                    'edit_item' => __('Edit Project Spotlight', 'acorn-site-customizations'),
                    'new_item' => __('New Project Spotlight', 'acorn-site-customizations'),
                    'view_item' => __('View Project Spotlight', 'acorn-site-customizations'),
                    'search_items' => __('Search Project Spotlights', 'acorn-site-customizations'),
                    'not_found' => __('No Project Spotlights found', 'acorn-site-customizations'),
                    'all_items' => __('Project Spotlights', 'acorn-site-customizations'),
                    'menu_name' => __('Project Spotlights', 'acorn-site-customizations'),
                ],
                'public' => true,
                'show_in_menu' => Acorn_Lander::ADMIN_MENU,
                'has_archive' => 'project-spotlights',
                'rewrite' => ['slug' => 'project-spotlight', 'with_front' => false],
                'supports' => ['title', 'editor', 'thumbnail', 'excerpt', 'author', 'revisions', 'custom-fields', 'comments'],
                // Keeps the blog's categories and tags; see Acorn_Lander_Functions::include_spotlights_in_term_archives().
                'taxonomies' => ['category', 'post_tag'],
                'show_in_rest' => true,
            ],
            [
                'slug' => 'testimonial',
                'labels' => [
                    'name' => __('Testimonials', 'acorn-site-customizations'),
                    'singular_name' => __('Testimonial', 'acorn-site-customizations'),
                    'add_new_item' => __('Add New Testimonial', 'acorn-site-customizations'),
                    'edit_item' => __('Edit Testimonial', 'acorn-site-customizations'),
                    'new_item' => __('New Testimonial', 'acorn-site-customizations'),
                    'view_item' => __('View Testimonial', 'acorn-site-customizations'),
                    'search_items' => __('Search Testimonials', 'acorn-site-customizations'),
                    'not_found' => __('No Testimonials found', 'acorn-site-customizations'),
                    'all_items' => __('Testimonials', 'acorn-site-customizations'),
                    'menu_name' => __('Testimonials', 'acorn-site-customizations'),
                ],
                'public' => true,
                'show_in_menu' => Acorn_Lander::ADMIN_MENU,
                'has_archive' => false,
                'rewrite' => ['slug' => 'testimonial', 'with_front' => false], 
                'taxonomies' => ['category', 'post_tag'],
                // Title = the person's name, editor = the quote (or a shorter one in Excerpt), featured image = their photo.
                'supports' => ['title', 'editor', 'thumbnail', 'excerpt', 'author'],
                'show_in_rest' => true,
                'meta' => [
                    'acorn_testimonial_role' => ['type' => 'text', 'label' => __('Job title', 'acorn-site-customizations')],
                    'acorn_testimonial_company' => ['type' => 'text', 'label' => __('Company', 'acorn-site-customizations')],
                ],
            ]
        ];
    }

    /**
     * Define the taxonomies to register.
     *
     * 'slug' is the taxonomy key; 'object_type' is the post types it applies to.
     * Everything else is passed straight to register_taxonomy().
     *
     * @return array
     */
    private function get_taxonomies_to_register() : array
    {
        return [
            [
                'slug' => 'verticals',
                'object_type' => ['acorn_landing_page', 'marketing-spotlight'],
                'labels' => [
                    'name' => __('Verticals', 'acorn-site-customizations'),
                    'singular_name' => __('Vertical', 'acorn-site-customizations'),
                    'add_new_item' => __('Add New Vertical', 'acorn-site-customizations'),
                ],
                // No /vertical/<term>/ pages. Vertical links go to the Project Spotlights archive filtered by
                // ?verticals=slug (comma-separated = any of them); see Acorn_Lander_Functions::get_project_spotlights_url().
                // 'public' stays true because WPBakery's Post Grid term picker only lists public taxonomies.
                'public' => true,
                'publicly_queryable' => true,
                'query_var' => 'verticals',
                'rewrite' => false,
                'hierarchical' => true,
                'show_admin_column' => true,
                'show_in_rest' => true,
            ],
            [
                // Matches Testimonials to landing pages: a page shows the testimonials that share its industry.
                // See Acorn_Lander_Functions::get_industry_testimonials().
                'slug' => 'industries',
                'object_type' => ['acorn_landing_page', 'testimonial'],
                'labels' => [
                    'name' => __('Industries', 'acorn-site-customizations'),
                    'singular_name' => __('Industry', 'acorn-site-customizations'),
                    'add_new_item' => __('Add New Industry', 'acorn-site-customizations'),
                ],
                // Only used for matching: no archive pages or ?industries= URLs.
                'public' => true,
                'publicly_queryable' => false,
                'show_in_nav_menus' => false,
                'query_var' => false,
                'rewrite' => false,
                'hierarchical' => true,
                'show_admin_column' => true,
                'show_in_rest' => true,
            ],
        ];
    }
}
