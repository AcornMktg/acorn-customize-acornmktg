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
            // Post types and taxonomies are defined in lib/class-acorn-config.php. Other plugins change them with
            // the 'acorn_lander_post_types' and 'acorn_lander_taxonomies' filters, which run here (init, priority 0).
            require_once plugin_dir_path( __FILE__ ) . 'lib/class-acorn-config.php';
            $this->post_types_to_register = Acorn_Lander_Config::post_types();
            $this->taxonomies_to_register = Acorn_Lander_Config::taxonomies();

            require_once plugin_dir_path( __FILE__ ) . 'lib/plugin-functions.php';

            if ( is_admin() ) {
                require_once plugin_dir_path( __FILE__ ) . 'lib/class-acorn-lander-admin.php';
                Acorn_Lander_Admin::run( $this->post_types_to_register, $this->taxonomies_to_register, $this->version );
            } else {
                Acorn_Lander_Functions::run( $this->post_types_to_register, $this->taxonomies_to_register, $this->version );
            }

            // Single posts' differences from stock Salient (they used to be edits in the theme's own files).
            require_once plugin_dir_path( __FILE__ ) . 'lib/class-acorn-blog.php';
            Acorn_Blog::run();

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
}
