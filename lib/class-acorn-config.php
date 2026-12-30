<?php
/**
 * Acorn_Lander_Config
 *
 * The one place this plugin's post types and taxonomies are defined.
 *
 * READ THIS FIRST (developers and AI agents)
 *
 * This plugin does the job of a child theme: the site's child theme slot is already taken, so site-specific
 * code goes here. Don't put it in Salient or call register_post_type() / register_taxonomy() elsewhere.
 *
 * To change OUR post types or taxonomies, edit default_post_types() / default_taxonomies() below.
 * To change them from ANOTHER plugin, use the filters. Both arrays are keyed by slug:
 *
 *     add_filter( 'acorn_lander_post_types', function ( array $post_types ) : array {
 *         $post_types['testimonial']['has_archive'] = 'testimonials';             // change one
 *         $post_types['case_study'] = [ 'label' => 'Case Studies', 'public' => true ]; // add one
 *         return $post_types;                                                     // always return the array
 *     } );
 *
 *     add_filter( 'acorn_lander_taxonomies', function ( array $taxonomies ) : array {
 *         $taxonomies['industries']['object_type'][] = 'page';                    // attach to another post type
 *         $taxonomies['regions'] = [ 'label' => 'Regions', 'object_type' => [ 'marketing-spotlight' ], 'hierarchical' => true ];
 *         return $taxonomies;
 *     } );
 *
 * How it fits together, all on 'init':
 *     priority 0   Acorn_Lander boots and calls post_types() / taxonomies(), which run the filters once.
 *     priority 10  Acorn_Lander_Functions registers the post types, then the taxonomies, then the post meta.
 *     priority 99  Rewrite rules flush by themselves if a slug, 'rewrite' or 'has_archive' changed.
 *
 * Rules:
 *   - Add filters before 'init': at the top level of a plugin file, or on 'plugins_loaded'. Later is too late.
 *   - Never move registration to 'admin_init'. It fires after 'init' and only in wp-admin, so the post types
 *     would be missing from the front end, the REST API and the admin menu.
 *   - Definitions stay in methods, not properties: PHP doesn't allow function calls such as __() in a
 *     property's default value.
 *   - Don't rename an existing slug. Saved posts and terms are stored under it, and other files refer to it.
 *     Change the labels or 'rewrite' instead.
 *   - Keep 'acorn_landing_page': the Acorn Customizations admin menu is its list screen.
 *
 * @package acorn-site-customizations
 */
if ( ! defined( 'ABSPATH' ) ) {
	exit; // if accessed directly
}

class Acorn_Lander_Config {

    /**
     * Post types to register: the defaults, after other plugins have filtered them.
     *
     * @return array[] List of definitions, each with a 'slug'.
     */
    public static function post_types() : array {
        $post_types = self::filtered( 'acorn_lander_post_types', self::default_post_types() );

        // Everything goes in the Acorn Customizations menu unless its definition sets 'show_in_menu'.
        return array_map( fn( $config ) => $config + [ 'show_in_menu' => Acorn_Lander::ADMIN_MENU ], $post_types );
    }

    /**
     * Taxonomies to register: the defaults, after other plugins have filtered them.
     *
     * @return array[] List of definitions, each with a 'slug' and an 'object_type'.
     */
    public static function taxonomies() : array {
        $taxonomies = self::filtered( 'acorn_lander_taxonomies', self::default_taxonomies() );

        return array_map( function ( $config ) {
            $config['object_type'] = (array) ( $config['object_type'] ?? [] );
            return $config;
        }, $taxonomies );
    }

    /**
     * Run a filter over definitions keyed by slug. A broken callback in another plugin must not take the
     * site down: if it throws or doesn't return an array, the defaults are used and the problem is logged.
     */
    private static function filtered( string $hook, array $defaults ) : array {
        $defaults = array_column( $defaults, null, 'slug' );

        try {
            $configs = apply_filters( $hook, $defaults );
            if ( ! is_array( $configs ) ) {
                throw new UnexpectedValueException( 'a callback did not return an array' );
            }
        } catch ( Throwable $e ) {
            error_log( "Acorn_Lander: ignoring the $hook filter: " . $e->getMessage() );
            $configs = $defaults;
        }

        $list = [];
        foreach ( $configs as $key => $config ) {
            // Added as $configs['my_slug'] = [...], or appended with its own 'slug'.
            $slug = is_array( $config ) ? ( $config['slug'] ?? ( is_string( $key ) ? $key : '' ) ) : '';
            if ( ! is_string( $slug ) || $slug === '' ) {
                error_log( "Acorn_Lander: skipped an entry from the $hook filter: it needs a slug and an array of settings." );
                continue;
            }
            $config['slug'] = $slug;
            $list[]         = $config;
        }
        return $list;
    }

    /**
     * This plugin's own post types.
     *
     * 'slug' is the post type key. 'meta' defines custom fields: the Details box in the editor plus registered
     * post meta (field types are listed in lib/class-acorn-lander-admin.php).
     * Everything else is passed straight to register_post_type().
     *
     * The WPBakery (Salient) editor is on for every post type here that supports 'editor'; see
     * Acorn_Lander_Functions::allow_wpbakery(). No need to tick it in WPBakery's Role Manager.
     */
    private static function default_post_types() : array {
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
                'has_archive' => false,
                'rewrite' => ['slug' => 'landing-page'],
                'supports' => ['title', 'editor', 'thumbnail'],
                // Categories pick which Agency Spotlights the page's button links to.
                'taxonomies' => ['post_tag', 'category'],
            ],
            [
                // Formerly blog posts in the "Project Spotlight" category. Index (archive) at /agency-spotlights/.
                'slug' => 'marketing-spotlight',
                'labels' => [
                    'name' => __('Agency Spotlights', 'acorn-site-customizations'),
                    'singular_name' => __('Agency Spotlight', 'acorn-site-customizations'),
                    'add_new_item' => __('Add New Agency Spotlight', 'acorn-site-customizations'),
                    'edit_item' => __('Edit Agency Spotlight', 'acorn-site-customizations'),
                    'new_item' => __('New Agency Spotlight', 'acorn-site-customizations'),
                    'view_item' => __('View Agency Spotlight', 'acorn-site-customizations'),
                    'search_items' => __('Search Agency Spotlights', 'acorn-site-customizations'),
                    'not_found' => __('No Agency Spotlights found', 'acorn-site-customizations'),
                    'all_items' => __('Agency Spotlights', 'acorn-site-customizations'),
                    'menu_name' => __('Agency Spotlights', 'acorn-site-customizations'),
                ],
                'public' => true,
                'has_archive' => 'agency-spotlights',
                'rewrite' => ['slug' => 'agency-spotlight', 'with_front' => false],
                'supports' => ['title', 'editor', 'thumbnail', 'excerpt', 'author', 'revisions', 'custom-fields', 'comments'],
                // Keeps the blog's categories and tags; see Acorn_Lander_Functions::include_spotlights_in_term_archives().
                'taxonomies' => ['category', 'post_tag'],
                'show_in_rest' => true,
                'meta' => [
                    // Used by the Industry Page grid in place of the featured image; see Acorn_Lander_Functions::spotlight_tiles().
                    'acorn_spotlight_grid_image' => ['type' => 'image', 'label' => __('Grid photo', 'acorn-site-customizations'), 'description' => __('For the photo grid on Industry Pages. Leave empty to use the featured image.', 'acorn-site-customizations')],
                ],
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
                'has_archive' => false,
                'rewrite' => ['slug' => 'testimonial', 'with_front' => false], 
                'taxonomies' => ['category', 'post_tag'],
                // Title = the person's name, editor = the quote (or a shorter one in Excerpt), featured image = its photo (optional; see testimonials_shortcode()).
                'supports' => ['title', 'editor', 'thumbnail', 'excerpt', 'author'],
                'show_in_rest' => true,
                'meta' => [
                    'acorn_testimonial_role' => ['type' => 'text', 'label' => __('Job title', 'acorn-site-customizations')],
                    'acorn_testimonial_company' => ['type' => 'text', 'label' => __('Company', 'acorn-site-customizations')],
                    'acorn_testimonial_spotlight' => ['type' => 'spotlight', 'label' => __('Agency Spotlight', 'acorn-site-customizations')],
                ],
            ],
        ];
    }

    /**
     * This plugin's own taxonomies.
     *
     * 'slug' is the taxonomy key. 'object_type' lists the post types it applies to.
     * 'default_terms' (slug => name) always exist: a missing one is created the next time someone opens wp-admin
     * (Acorn_Lander_Admin::create_default_terms()), and they can't be deleted there
     * (Acorn_Lander_Functions::protect_default_terms()). They are matched by slug, so renaming one in wp-admin is
     * fine but changing its slug makes a second term. Changing a name here doesn't rename the existing term.
     * Removing a line here only makes that term deletable. Other terms are ordinary content, added in wp-admin.
     * (Not WordPress's own 'default_term', which is the one term given to untagged posts.)
     * Everything else is passed straight to register_taxonomy().
     */
    private static function default_taxonomies() : array {
        // Both go on Industry Pages, Agency Spotlights, Testimonials and Marketing Insights (blog posts, 'post').
        return [
            [
                // Who the work was for. Matches Testimonials and Agency Spotlights to Industry Pages: a page shows the
                // ones that share its industry. See Acorn_Lander_Functions::get_industry_testimonials() and spotlight_tiles().
                'slug' => 'industries',
                'object_type' => ['acorn_landing_page', 'marketing-spotlight', 'testimonial', 'post'],
                'labels' => [
                    'name' => __('Industries', 'acorn-site-customizations'),
                    'singular_name' => __('Industry', 'acorn-site-customizations'),
                    'add_new_item' => __('Add New Industry', 'acorn-site-customizations'),
                    'edit_item' => __('Edit Industry', 'acorn-site-customizations'),
                    'search_items' => __('Search Industries', 'acorn-site-customizations'),
                    'all_items' => __('All Industries', 'acorn-site-customizations'),
                    'not_found' => __('No Industries found', 'acorn-site-customizations'),
                ],
                'default_terms' => [
                    'automotive' => 'Automotive',
                    'construction-home-services' => 'Construction & Home Services',
                    'food-beverage' => 'Food & Beverage',
                    'healthcare-dental' => 'Healthcare & Dental',
                    'manufacturing-industrial' => 'Manufacturing & Industrial',
                    'tourism-attractions' => 'Tourism & Attractions',
                ],
                // Only used for matching: no archive pages or ?industries= URLs.
                // 'public' stays true because WPBakery's Post Grid term picker only lists public taxonomies.
                'public' => true,
                'publicly_queryable' => false,
                'show_in_nav_menus' => false,
                'query_var' => false,
                'rewrite' => false,
                'hierarchical' => true,
                'show_admin_column' => true,
                'show_in_rest' => true,
            ],
            [
                // What Acorn did. Not the Services pages (/services/...), which are ordinary pages. Don't turn on
                // 'query_var' or 'rewrite': they could clash with those pages and with form fields named "services".
                'slug' => 'services',
                'object_type' => ['acorn_landing_page', 'marketing-spotlight', 'testimonial', 'post'],
                'labels' => [
                    'name' => __('Services', 'acorn-site-customizations'),
                    'singular_name' => __('Service', 'acorn-site-customizations'),
                    'add_new_item' => __('Add New Service', 'acorn-site-customizations'),
                    'edit_item' => __('Edit Service', 'acorn-site-customizations'),
                    'search_items' => __('Search Services', 'acorn-site-customizations'),
                    'all_items' => __('All Services', 'acorn-site-customizations'),
                    'not_found' => __('No Services found', 'acorn-site-customizations'),
                ],
                'default_terms' => [
                    'marketing-strategy' => 'Marketing Strategy',
                    'branding' => 'Branding',
                    'graphic-design' => 'Graphic Design',
                    'content-development-seo' => 'Content Development & SEO',
                    'lead-generation' => 'Lead Generation',
                    'digital-marketing' => 'Digital Marketing',
                    'traditional-advertising' => 'Traditional Advertising',
                    'video-production' => 'Video Production',
                    'web-development' => 'Web Development',
                    'photography' => 'Photography',
                    'signage-merchandising' => 'Signage & Merchandising',
                    'promo-products-apparel' => 'Promo Products & Apparel',
                ],
                // Only used for matching: no archive pages or ?services= URLs.
                // 'public' stays true because WPBakery's Post Grid term picker only lists public taxonomies.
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
