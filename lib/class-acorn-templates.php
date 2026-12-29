<?php
/**
 * Acorn_Templates
 *
 * Page templates by naming convention, for single posts of any post type. A Salient Global Section whose slug is
 *
 *     {post-type}-{slot}            e.g. acorn-landing-page-footer
 *     {post-type}-{slot}-{anything} e.g. marketing-spotlight-after-content-1-buttons
 *
 * is placed by its name; its display conditions in Salient are ignored. (Underscores in the post type become hyphens.)
 *
 *  header          Replaces the site's header and navigation.
 *  before-content  Added above the content. Every match shows, in slug order.
 *  after-content   Added below the content. Every match shows, in slug order.
 *  footer          Replaces the site's footer sections, and the after-content sections set to show everywhere.
 *  archive         Replaces the post type's archive listing (Acorn_Lander_Functions::archive_template()).
 *
 * Header and footer: the name without an ending is the post type's default; names with an ending are extra choices
 * in the "Header and footer" box on each post, next to "Site" and "None".
 * Default lookup: Global Section, then templates/sections/{name}.php (theme: acorn-site-customizations/sections/), then the site's own.
 *
 * @package acorn-site-customizations
 */
if ( ! defined( 'ABSPATH' ) ) {
	exit; // if accessed directly
}

class Acorn_Templates {

    const SECTION = 'salient_g_sections';
    const SLOTS   = [ 'header', 'before-content', 'after-content', 'footer', 'archive' ];
    const FRAME   = [ 'header', 'footer' ];                       // slots that replace the site's, with a choice per post
    const META    = '_acorn_template_';                           // + slot: '' (default), 'site', 'none' or a section's slug
    const NONCE   = 'acorn_templates_nonce';

    const FOOTER_HOOKS = [ 'nectar_hook_global_section_footer', 'nectar_hook_global_section_parallax_footer', 'nectar_hook_global_section_after_footer' ];
    const AFTER_HOOK   = 'nectar_hook_global_section_after_content';
    const BEFORE_HOOK  = 'nectar_hook_before_content_global_section';
    const NAV_HOOK     = 'nectar_hook_global_section_after_header_navigation';

    /** The post being viewed: [ 'type' => …, 'header' => source, 'footer' => source ]. Null when no template applies. */
    private static $current = null;

    /** Post types from this plugin: they always get the "Header and footer" box. */
    private static $own_types = [];

    public static function run( array $own_types ) : void {
        self::$own_types = $own_types;

        add_action( 'wp', [ self::class, 'setup' ], 5 );          // before Salient places its sections (10)
        add_action( 'wp', [ self::class, 'load_assets' ], 11 );   // after Salient lists the content it loads styles for (10)
        add_filter( 'salient_global_section_allow_display', [ self::class, 'allow_section' ] );
        add_action( 'get_header', [ self::class, 'replace_header' ], 0 );

        if ( is_admin() ) {
            add_action( 'add_meta_boxes', [ self::class, 'add_meta_box' ] );
            add_action( 'save_post', [ self::class, 'save_meta_box' ] );
        }
    }

    /* ------------------------------------------------------------------ names */

    public static function name( string $post_type, string $slot ) : string {
        return str_replace( '_', '-', $post_type ) . '-' . $slot;
    }

    /** Published Global Sections named for a post type's slot: [ slug => ID ], in slug order. */
    public static function sections( string $post_type, string $slot ) : array {
        static $all = null;
        if ( $all === null ) {
            $all = [];
            if ( post_type_exists( self::SECTION ) ) {
                $posts = get_posts( [
                    'post_type'        => self::SECTION,
                    'post_status'      => 'publish',
                    'numberposts'      => -1,
                    'suppress_filters' => false, // let WPML swap in the translated section
                ] );
                foreach ( $posts as $post ) {
                    $all[ str_replace( '_', '-', $post->post_name ) ] = $post->ID;
                }
                ksort( $all, SORT_NATURAL );
            }
        }
        $name = self::name( $post_type, $slot );
        return array_filter( $all, fn( $slug ) => $slug === $name || strpos( $slug, $name . '-' ) === 0, ARRAY_FILTER_USE_KEY );
    }

    /** templates/sections/{name}.php, or the theme's copy; '' if there is none. */
    public static function file( string $post_type, string $slot ) : string {
        $name  = self::name( $post_type, $slot );
        $theme = locate_template( "acorn-site-customizations/sections/$name.php" );
        $ours  = plugin_dir_path( ACORN_LANDER_FILE ) . "templates/sections/$name.php";
        return $theme ?: ( is_readable( $ours ) ? $ours : '' );
    }

    /** Where a post type's header or footer comes from: a section's ID, a file's path, or 'site'. */
    public static function default_source( string $post_type, string $slot ) {
        $sections = self::sections( $post_type, $slot );
        return $sections[ self::name( $post_type, $slot ) ] ?? ( self::file( $post_type, $slot ) ?: 'site' );
    }

    /** The same for one post, with its own choice applied; also 'none'. A choice that no longer exists falls back to the default. */
    public static function source( WP_Post $post, string $slot ) {
        $choice = (string) get_post_meta( $post->ID, self::META . $slot, true );
        if ( $choice === 'site' || $choice === 'none' ) {
            return $choice;
        }
        return self::sections( $post->post_type, $slot )[ $choice ] ?? self::default_source( $post->post_type, $slot );
    }

    /* ------------------------------------------------------------------ front end */

    public static function setup() : void {
        $post = is_singular() ? get_queried_object() : null;
        if ( ! $post instanceof WP_Post || $post->post_type === self::SECTION ) {
            return;
        }
        self::$current = [
            'type'   => $post->post_type,
            'header' => self::source( $post, 'header' ),
            'footer' => self::source( $post, 'footer' ),
        ];

        foreach ( [ 'before-content' => self::BEFORE_HOOK, 'after-content' => self::AFTER_HOOK ] as $slot => $hook ) {
            foreach ( self::sections( $post->post_type, $slot ) as $id ) {
                add_action( $hook, fn() => self::output( $id, $hook ), 5 ); // before Salient's default priority (10)
            }
        }
        if ( self::$current['footer'] !== 'site' ) {
            add_action( self::FOOTER_HOOKS[0], fn() => self::output( self::$current['footer'], self::FOOTER_HOOKS[0] ) );
        }
    }

    /** @param int|string $source Section ID, file path or 'none'. */
    private static function output( $source, string $location ) : void {
        if ( is_int( $source ) ) {
            if ( class_exists( 'Nectar_Global_Sections_Render' ) ) {
                Nectar_Global_Sections_Render::get_instance()->output_global_section( $source, $location );
            }
        } elseif ( $source !== 'none' && $source !== 'site' ) {
            load_template( $source, false );
        }
    }

    /** Salient only loads element styles for sections it places itself, so tell it about ours. */
    public static function load_assets() : void {
        if ( ! self::$current || ! class_exists( 'NectarElAssets' ) ) {
            return;
        }
        $ids = array_merge(
            array_values( self::sections( self::$current['type'], 'before-content' ) ),
            array_values( self::sections( self::$current['type'], 'after-content' ) ),
            array_filter( [ self::$current['header'], self::$current['footer'] ], 'is_int' )
        );
        foreach ( $ids as $id ) {
            NectarElAssets::$templatera_content[] = (string) get_post_field( 'post_content', $id );
        }
    }

    /**
     * While Salient places its sections (the section is the current post): skip the ones placed by name, and the
     * sitewide ones that a replaced header or footer stands in for. A section aimed at this post type or post stays after the content.
     */
    public static function allow_section( $allow ) {
        $id = get_the_ID();
        if ( ! $allow || ! self::$current || ! $id || get_post_type( $id ) !== self::SECTION ) {
            return $allow;
        }
        foreach ( self::SLOTS as $slot ) {
            if ( in_array( $id, self::sections( self::$current['type'], $slot ), true ) ) {
                return false;
            }
        }

        $locations = self::option_values( $id, 'nectar_g_section_locations', 'location' );
        $targeted  = (bool) array_intersect(
            self::option_values( $id, 'nectar_g_section_conditions', 'condition' ),
            [ 'single__pt__' . self::$current['type'], 'post_type__' . self::$current['type'], 'specific_post' ]
        );
        if ( self::$current['footer'] !== 'site' && ( array_intersect( $locations, self::FOOTER_HOOKS ) || ( ! $targeted && in_array( self::AFTER_HOOK, $locations, true ) ) ) ) {
            return false;
        }
        if ( self::$current['header'] !== 'site' && ! $targeted && in_array( self::NAV_HOOK, $locations, true ) ) {
            return false;
        }
        return $allow;
    }

    /** Values of one kind of option in Salient's saved locations or conditions. */
    private static function option_values( int $id, string $meta_key, string $type ) : array {
        $values = [];
        foreach ( (array) get_post_meta( $id, $meta_key, true ) as $row ) {
            foreach ( (array) ( ( (array) $row )['options'] ?? [] ) as $option ) {
                $option = (array) $option;
                if ( ( $option['type'] ?? '' ) === $type && is_string( $option['value'] ?? null ) ) {
                    $values[] = $option['value'];
                }
            }
        }
        return $values;
    }

    /**
     * Any template's get_header(): print our <head> and header instead of the theme's, whichever template is in use.
     * WordPress still loads the theme's header.php after this action, once per request, so load it here and discard it.
     */
    public static function replace_header() : void {
        if ( ! self::$current || self::$current['header'] === 'site' || ! did_action( 'template_redirect' ) ) {
            return;
        }
        $source = self::$current['header'];
        self::$current['header'] = 'site'; // once
        load_template( plugin_dir_path( ACORN_LANDER_FILE ) . 'templates/header-no-nav.php', true, [
            'print_header' => fn() => self::output( $source, 'acorn-template-header' ),
        ] );

        foreach ( [ 'wp_head', 'nectar_hook_after_body_open', 'nectar_hook_before_header_nav', 'nectar_hook_after_outer_wrap_open' ] as $hook ) {
            remove_all_actions( $hook ); // already ran in ours
        }
        add_filter( 'pre_wp_nav_menu', '__return_empty_string' ); // else the menu's IDs are used up before the mobile menu prints
        ob_start();
        locate_template( [ 'header.php' ], true );
        ob_end_clean();
        remove_filter( 'pre_wp_nav_menu', '__return_empty_string' );
    }

    /* ------------------------------------------------------------------ "Header and footer" box */

    private static function has_box( string $post_type ) : bool {
        if ( $post_type === self::SECTION || ! is_post_type_viewable( $post_type ) ) {
            return false;
        }
        if ( in_array( $post_type, self::$own_types, true ) ) {
            return true;
        }
        foreach ( self::FRAME as $slot ) {
            if ( self::sections( $post_type, $slot ) || self::file( $post_type, $slot ) ) {
                return true;
            }
        }
        return false;
    }

    /** Dropdown choices for a post type's header or footer: [ saved value => label ]. */
    private static function choices( string $post_type, string $slot ) : array {
        $default = self::default_source( $post_type, $slot );
        $choices = [ '' => 'Default (' . self::describe( $default ) . ')', 'site' => "Site $slot", 'none' => "No $slot" ];
        foreach ( self::sections( $post_type, $slot ) as $slug => $id ) {
            if ( $id !== $default ) {
                $choices[ $slug ] = get_the_title( $id );
            }
        }
        return $choices;
    }

    /** @param int|string $source */
    private static function describe( $source ) : string {
        return is_int( $source ) ? get_the_title( $source ) : ( $source === 'site' ? 'the site\'s' : 'built in' );
    }

    public static function add_meta_box( string $post_type ) : void {
        if ( self::has_box( $post_type ) ) {
            add_meta_box( 'acorn-templates', 'Header and footer', [ self::class, 'render_meta_box' ], $post_type, 'side' );
        }
    }

    public static function render_meta_box( WP_Post $post ) : void {
        wp_nonce_field( self::NONCE, self::NONCE );
        foreach ( self::FRAME as $slot ) {
            $saved = (string) get_post_meta( $post->ID, self::META . $slot, true );
            echo '<p><label><strong>' . esc_html( ucfirst( $slot ) ) . '</strong><br><select class="widefat" name="' . esc_attr( self::META . $slot ) . '">';
            foreach ( self::choices( $post->post_type, $slot ) as $value => $label ) {
                echo '<option value="' . esc_attr( $value ) . '"' . selected( $saved, (string) $value, false ) . '>' . esc_html( html_entity_decode( $label, ENT_QUOTES, 'UTF-8' ) ) . '</option>';
            }
            echo '</select></label></p>';
        }
    }

    public static function save_meta_box( int $post_id ) : void {
        if ( ! isset( $_POST[ self::NONCE ] ) || ! wp_verify_nonce( sanitize_key( $_POST[ self::NONCE ] ), self::NONCE )
            || wp_is_post_autosave( $post_id ) || wp_is_post_revision( $post_id ) || ! current_user_can( 'edit_post', $post_id ) ) {
            return;
        }
        foreach ( self::FRAME as $slot ) {
            $value = sanitize_title( wp_unslash( $_POST[ self::META . $slot ] ?? '' ) );
            if ( $value !== '' && isset( self::choices( (string) get_post_type( $post_id ), $slot )[ $value ] ) ) {
                update_post_meta( $post_id, self::META . $slot, $value );
            } else {
                delete_post_meta( $post_id, self::META . $slot );
            }
        }
    }

    /* ------------------------------------------------------------------ overview on the In Development screen */

    public static function render_overview() : void {
        $types = array_filter( get_post_types( [ 'public' => true ], 'objects' ), fn( $type ) => $type->name === 'post' || $type->name === 'page' || self::has_box( $type->name ) );

        echo '<h2>Page templates</h2><p>Name a Global Section as shown and it\'s used on every page of that type. Add an ending for more than one, like <code>-1-buttons</code>. '
            . 'Header and footer replace the site\'s; ones with an ending become choices in the "Header and footer" box on each page.</p>';
        echo '<table class="widefat striped" style="max-width:1000px;margin-bottom:20px"><thead><tr><th>Type</th><th>Global Section name</th><th>Now showing</th></tr></thead><tbody>';
        foreach ( $types as $type ) {
            foreach ( self::SLOTS as $slot ) {
                if ( $slot === 'archive' && ( ! $type->has_archive || $type->name === 'post' ) ) {
                    continue;
                }
                $name  = self::name( $type->name, $slot );
                $found = [];
                foreach ( self::sections( $type->name, $slot ) as $slug => $id ) {
                    $found[] = '<a href="' . esc_url( get_edit_post_link( $id ) ) . '">' . esc_html( get_the_title( $id ) ) . '</a>'
                        . ( in_array( $slot, self::FRAME, true ) && $slug !== $name ? ' (choice)' : '' );
                }
                if ( in_array( $slot, self::FRAME, true ) && ! is_int( self::default_source( $type->name, $slot ) ) ) {
                    array_unshift( $found, esc_html( ucfirst( self::describe( self::default_source( $type->name, $slot ) ) ) ) );
                }
                $new = add_query_arg( [ 'post_type' => self::SECTION, 'post_title' => rawurlencode( ucwords( str_replace( '-', ' ', $name ) ) ) ], admin_url( 'post-new.php' ) );
                echo '<tr><td>' . esc_html( $type->labels->name ) . '</td><td><code>' . esc_html( $name ) . '</code> <a href="' . esc_url( $new ) . '">Add</a></td><td>'
                    . ( $found ? implode( ', ', $found ) : '&mdash;' ) . '</td></tr>'; // phpcs:ignore WordPress.Security.EscapeOutput -- escaped above
            }
        }
        echo '</tbody></table>';
    }
}
