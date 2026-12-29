<?php
/**
 * Acorn_Template_Files
 *
 * Keeps chosen Salient Global Sections as files in theme-templates/sections/, so they survive an Acorn Sync
 * database pull and can be compared in git. A section is kept when its files exist: the "Keep my version"
 * checkbox on the Theme Templates screen adds and removes them.
 *
 *  - Files are rewritten whenever a kept section is saved, and once more when a pull starts; if that fails, the pull stops.
 *  - After a pull (LOCAL only) the kept version is put back, over the other site's if it has one.
 *  - New industry page: a draft built from theme-templates/layouts/industry.html.
 *
 * Files hold {{home_url}} and {{section:slug}} instead of this site's address and post IDs.
 *
 * @package acorn-site-customizations
 */
if ( ! defined( 'ABSPATH' ) ) {
	exit; // if accessed directly
}

class Acorn_Template_Files {

    const CAPABILITY = 'manage_options';
    const SECTION    = Acorn_Templates::SECTION;
    const PULL_ROUTE = '/acorn-sync/v1/local/db/pull/start';
    const LOG        = 'acorn_theme_templates_log';

    /** Post meta that belongs to the editing session, not the section. */
    const SKIP_META = [ '_edit_lock', '_edit_last', '_encloseme', '_pingme', '_wp_old_slug', '_wp_old_date' ];

    /** Kept sections changed in this request: [ slug => true ]. */
    private static $changed = [];

    public static function run() : void {
        add_action( 'acorn_sync_after_db', [ self::class, 'after_sync' ] );
        add_filter( 'rest_request_before_callbacks', [ self::class, 'save_before_pull' ], 10, 3 );
        if ( self::is_local() ) {
            add_action( 'save_post_' . self::SECTION, [ self::class, 'note_change' ] );
            foreach ( [ 'added', 'updated', 'deleted' ] as $what ) {
                add_action( $what . '_post_meta', fn( $meta_id, $post_id ) => self::note_change( (int) $post_id ), 10, 2 );
            }
            add_action( 'shutdown', [ self::class, 'save_changed' ] );
        }
    }

    /* ------------------------------------------------------------------ files */

    private static function dir() : string {
        return plugin_dir_path( ACORN_LANDER_FILE ) . 'theme-templates/';
    }

    /** Slugs of the kept sections. */
    public static function kept() : array {
        return array_map( fn( $path ) => basename( $path, '.html' ), glob( self::dir() . 'sections/*.html' ) ?: [] );
    }

    public static function keep( string $slug ) : void {
        $post = self::find_section( $slug );
        if ( ! $post ) {
            throw new RuntimeException( "Global Section \"$slug\" is missing." );
        }
        self::write_files( $slug, self::export( $post ) );
    }

    public static function forget( string $slug ) : void {
        if ( ! in_array( $slug, self::kept(), true ) ) {
            return;
        }
        foreach ( [ 'html', 'json' ] as $ext ) {
            $file = self::dir() . "sections/$slug.$ext";
            if ( is_file( $file ) && ! unlink( $file ) ) {
                throw new RuntimeException( "Can't delete $file" );
            }
        }
    }

    private static function write_files( string $slug, array $files ) : void {
        $dir = self::dir() . 'sections';
        if ( ! wp_mkdir_p( $dir ) ) {
            throw new RuntimeException( "Can't create $dir" );
        }
        foreach ( $files as $ext => $body ) {
            if ( file_put_contents( "$dir/$slug.$ext", $body, LOCK_EX ) !== strlen( $body ) ) {
                throw new RuntimeException( "Can't write $dir/$slug.$ext" );
            }
        }
    }

    public static function note_change( int $post_id ) : void {
        $post = get_post( $post_id );
        if ( $post && $post->post_type === self::SECTION && $post->post_name !== '' && $post->post_status !== 'trash' ) {
            self::$changed[ $post->post_name ] = true;
        }
    }

    /** At the end of the request, once Salient has saved its settings too. The save at the start of a pull is the one that has to work. */
    public static function save_changed() : void {
        if ( get_option( 'acorn_sync_finalize' ) ) {
            return; // just after a pull, before after_sync(): the database holds the other site's versions
        }
        foreach ( array_intersect( self::kept(), array_map( 'strval', array_keys( self::$changed ) ) ) as $slug ) {
            try {
                self::keep( $slug );
            } catch ( Throwable $e ) {
                error_log( 'Acorn theme templates: ' . $e->getMessage() );
            }
        }
    }

    public static function is_local() : bool {
        $role = defined( 'ACORN_SYNC_ROLE' ) ? ACORN_SYNC_ROLE : getenv( 'ACORN_SYNC_ROLE' );
        return strtoupper( trim( (string) $role ) ) === 'LOCAL';
    }

    public static function find_section( string $slug ) : ?WP_Post {
        $found = get_posts( [
            'post_type'   => self::SECTION,
            'name'        => $slug,
            'post_status' => [ 'publish', 'draft', 'private', 'pending', 'future' ],
            'numberposts' => 1,
        ] );
        return $found[0] ?? null;
    }

    /** The two files for a section, as they'd be written now: [ 'html' => …, 'json' => … ]. */
    private static function export( WP_Post $post ) : array {
        $content = preg_replace_callback( '/(\[nectar_global_section\b[^\]]*?\bid=")(\d+)(")/', function ( $m ) {
            $target = get_post( (int) $m[2] );
            return $target && $target->post_type === self::SECTION ? $m[1] . '{{section:' . $target->post_name . '}}' . $m[3] : $m[0];
        }, $post->post_content );

        $meta = [];
        foreach ( get_post_meta( $post->ID ) as $key => $values ) {
            if ( ! in_array( $key, self::SKIP_META, true ) ) {
                $meta[ $key ] = array_map( 'maybe_unserialize', $values );
            }
        }
        ksort( $meta );

        return [
            'html' => str_replace( home_url(), '{{home_url}}', $content ),
            'json' => wp_json_encode( [ 'title' => $post->post_title, 'status' => $post->post_status, 'meta' => $meta ], JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE ) . "\n",
        ];
    }

    /** The saved files for a section, or null. */
    private static function saved( string $slug ) : ?array {
        $base = self::dir() . "sections/$slug";
        if ( ! is_readable( "$base.html" ) || ! is_readable( "$base.json" ) ) {
            return null;
        }
        return [ 'html' => file_get_contents( "$base.html" ), 'json' => file_get_contents( "$base.json" ) ];
    }

    private static function fill( string $content, array $values = [] ) : string {
        $content = strtr( $content, [ '{{home_url}}' => home_url() ] + $values );
        return preg_replace_callback( '/\{\{section:([a-z0-9_-]+)\}\}/', function ( $m ) {
            $section = self::find_section( $m[1] );
            if ( ! $section ) {
                throw new RuntimeException( "Global Section \"{$m[1]}\" is missing." );
            }
            return (string) $section->ID;
        }, $content );
    }

    /* ------------------------------------------------------------------ save and restore */

    /** Writes each kept section to its files. One that's gone from the database keeps its last saved files. */
    public static function save() : void {
        foreach ( self::kept() as $slug ) {
            $post = self::find_section( $slug );
            if ( $post ) {
                $files = self::export( $post );
                if ( $files !== self::saved( $slug ) ) {
                    self::write_files( $slug, $files );
                }
            }
        }
    }

    /** Puts one kept section back in the database, over the current one if there is one. */
    public static function restore( string $slug ) : string {
        $saved = self::saved( $slug );
        if ( ! $saved ) {
            throw new RuntimeException( "Nothing is saved for \"$slug\"." );
        }
        $post = self::find_section( $slug );
        if ( $post && self::export( $post ) === $saved ) {
            return 'already matched';
        }
        self::write_section( $slug, $saved, $post );
        return $post ? 'put your version back' : 'added back';
    }

    /** True when a kept section's database copy is missing or not what's in its files (e.g. after git brings new files). */
    public static function is_stale( string $slug ) : bool {
        $saved = self::saved( $slug );
        $post  = self::find_section( $slug );
        return $saved && ( ! $post || self::export( $post ) !== $saved );
    }

    private static function write_section( string $slug, array $saved, ?WP_Post $post ) : void {
        $data = json_decode( $saved['json'] ); // objects stay objects: Salient stores its conditions that way
        if ( ! is_object( $data ) || ! isset( $data->title, $data->status, $data->meta ) ) {
            throw new RuntimeException( "The saved settings for \"$slug\" can't be read." );
        }

        $id = self::insert_post( [
            'ID'           => $post ? $post->ID : 0,
            'post_type'    => self::SECTION,
            'post_name'    => $slug,
            'post_title'   => $data->title,
            'post_status'  => $data->status,
            'post_content' => self::fill( $saved['html'] ),
        ] );

        foreach ( array_keys( get_post_meta( $id ) ) as $key ) {
            if ( ! in_array( $key, self::SKIP_META, true ) ) {
                delete_post_meta( $id, $key );
            }
        }
        foreach ( (array) $data->meta as $key => $values ) {
            foreach ( $values as $value ) {
                add_post_meta( $id, $key, wp_slash( $value ) );
            }
        }
    }

    /** wp_insert_post() for our own files: no HTML filtering, and an author even when nobody is logged in. */
    private static function insert_post( array $post ) : int {
        if ( empty( $post['ID'] ) ) {
            $admins              = get_users( [ 'role' => 'administrator', 'number' => 1, 'orderby' => 'ID', 'fields' => 'ID' ] );
            $post['post_author'] = get_current_user_id() ?: (int) ( $admins[0] ?? 0 );
        } else {
            $post['post_author'] = (int) get_post( $post['ID'] )->post_author;
        }
        $filtered = has_filter( 'content_save_pre', 'wp_filter_post_kses' ) !== false;
        if ( $filtered ) {
            kses_remove_filters();
        }
        try {
            $id = wp_insert_post( wp_slash( $post ), true );
        } finally {
            if ( $filtered ) {
                kses_init_filters();
            }
        }
        if ( is_wp_error( $id ) ) {
            throw new RuntimeException( $id->get_error_message() );
        }
        return (int) $id;
    }

    /* ------------------------------------------------------------------ Acorn Sync */

    /** When LOCAL starts a database pull: save first. An error here stops the pull before it changes anything. */
    public static function save_before_pull( $response, $handler, $request ) {
        if ( is_wp_error( $response ) || $request->get_route() !== self::PULL_ROUTE || ! self::is_local() || ! current_user_can( self::CAPABILITY ) ) {
            return $response;
        }
        try {
            self::save();
        } catch ( Throwable $e ) {
            return new WP_Error( 'acorn_theme_templates', 'Your theme templates could not be saved, so the pull was not started. ' . $e->getMessage(), [ 'status' => 500 ] );
        }
        return $response;
    }

    /** After a database swap. Runs inside Acorn Sync's request, so nothing may escape. */
    public static function after_sync() : void {
        if ( ! self::is_local() ) {
            return;
        }
        $log = [];
        foreach ( self::kept() as $slug ) {
            try {
                $log[] = $slug . ': ' . self::restore( $slug );
            } catch ( Throwable $e ) {
                $log[] = $slug . ': not restored. ' . $e->getMessage();
            }
        }
        update_option( self::LOG, [ 'time' => time(), 'log' => $log ], false );
    }

    /* ------------------------------------------------------------------ new industry page */

    public static function create_landing_page( string $industry, string $headline = '' ) : int {
        $industry = trim( str_replace( [ '[', ']', '"', '{', '}' ], '', wp_strip_all_tags( $industry ) ) );
        if ( $industry === '' ) {
            throw new RuntimeException( 'Type an industry.' );
        }
        $layout = self::dir() . 'layouts/industry.html';
        if ( ! is_readable( $layout ) ) {
            throw new RuntimeException( 'The industry page layout file is missing.' );
        }

        $category = self::term_id( $industry, 'category' );
        $content  = self::fill( file_get_contents( $layout ), [
            '{{industry}}' => esc_html( $industry ),
            '{{tiles}}'    => rawurlencode( wp_json_encode( self::spotlight_tiles( $category ) ) ),
        ] );

        $id = self::insert_post( [
            'post_type'    => 'acorn_landing_page',
            'post_status'  => 'draft',
            'post_title'   => $headline !== '' ? $headline : "Marketing that helps $industry businesses grow.",
            'post_content' => $content,
        ] );
        wp_set_object_terms( $id, [ $category ], 'category' );
        wp_set_object_terms( $id, [ self::term_id( $industry, 'industries' ) ], 'industries' );
        update_post_meta( $id, '_wpb_vc_js_status', 'true' );
        return $id;
    }

    private static function term_id( string $name, string $taxonomy ) : int {
        $term = get_term_by( 'name', $name, $taxonomy );
        if ( $term ) {
            return (int) $term->term_id;
        }
        $made = wp_insert_term( $name, $taxonomy );
        if ( is_wp_error( $made ) ) {
            throw new RuntimeException( $made->get_error_message() );
        }
        return (int) $made['term_id'];
    }

    /** Work Mosaic tiles from the category's five newest published spotlights that have a featured image. */
    private static function spotlight_tiles( int $category ) : array {
        $posts = get_posts( [
            'post_type'   => Acorn_Lander_Functions::PROJECT_SPOTLIGHTS,
            'post_status' => 'publish',
            'numberposts' => 5,
            'category'    => $category,
            'meta_key'    => '_thumbnail_id',
        ] );
        return array_map( fn( $post ) => [
            'image'  => (string) get_post_thumbnail_id( $post ),
            'client' => preg_replace( '/^Project Spotlight:\s*/i', '', html_entity_decode( get_the_title( $post ), ENT_QUOTES, 'UTF-8' ) ),
            'link'   => wp_make_link_relative( get_permalink( $post ) ),
        ], $posts );
    }
}
