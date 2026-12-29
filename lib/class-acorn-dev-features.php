<?php
/**
 * Acorn_Dev_Features
 *
 * Keeps in-development work that lives in the database (Salient Global Sections) as files in in-development/,
 * so it survives an Acorn Sync database pull and can be compared in git.
 *
 *  - Save:    database -> files. Also runs by itself when a pull starts; if it fails, the pull stops.
 *  - Restore: files -> database, matched by slug. After a pull (LOCAL only) it adds what's missing and never
 *             changes a section the pulled database already has. Replacing is a separate button.
 *  - New landing page: a draft built from in-development/landing-pages/layouts/industry.html.
 *
 * Files hold {{home_url}} and {{section:slug}} instead of this site's address and post IDs.
 *
 * @package acorn-site-customizations
 */
if ( ! defined( 'ABSPATH' ) ) {
	exit; // if accessed directly
}

class Acorn_Dev_Features {

    const PAGE       = 'acorn-in-development';
    const ACTION     = 'acorn_dev_features';
    const CAPABILITY = 'manage_options';
    const SECTION    = 'salient_g_sections';
    const PULL_ROUTE = '/acorn-sync/v1/local/db/pull/start';

    /** Post meta that belongs to the editing session, not the section. */
    const SKIP_META = [ '_edit_lock', '_edit_last', '_encloseme', '_pingme' ];

    public static function run() : void {
        add_action( 'acorn_sync_after_db', [ self::class, 'after_sync' ] );
        add_filter( 'rest_request_before_callbacks', [ self::class, 'save_before_pull' ], 10, 3 );
        if ( is_admin() ) {
            add_action( 'admin_menu', [ self::class, 'add_page' ], 12 );
            add_action( 'admin_post_' . self::ACTION, [ self::class, 'handle' ] );
        }
    }

    /* ------------------------------------------------------------------ features and files */

    private static function dir() : string {
        return plugin_dir_path( ACORN_LANDER_FILE ) . 'in-development/';
    }

    /**
     * [ folder name => [ label, enabled, sections ] ]. A feature's 'post_type' adds every section named for that
     * post type (see Acorn_Templates), in the database or already saved, so new ones don't have to be listed.
     */
    public static function features() : array {
        $features = [];
        foreach ( glob( self::dir() . '*/feature.php' ) ?: [] as $file ) {
            $feature = array_merge( [ 'label' => '', 'enabled' => false, 'post_type' => '', 'sections' => [] ], (array) include $file );
            if ( $feature['post_type'] ) {
                foreach ( Acorn_Templates::SLOTS as $slot ) {
                    $name  = Acorn_Templates::name( $feature['post_type'], $slot );
                    $saved = array_map( fn( $path ) => basename( $path, '.html' ), glob( dirname( $file ) . "/sections/$name*.html" ) ?: [] );
                    $saved = array_filter( $saved, fn( $slug ) => $slug === $name || strpos( $slug, "$name-" ) === 0 );
                    $feature['sections'] = array_merge( $feature['sections'], array_map( 'strval', array_keys( Acorn_Templates::sections( $feature['post_type'], $slot ) ) ), $saved );
                }
                $feature['sections'] = array_values( array_unique( $feature['sections'] ) );
            }
            $features[ basename( dirname( $file ) ) ] = $feature;
        }
        return $features;
    }

    private static function is_local() : bool {
        $role = defined( 'ACORN_SYNC_ROLE' ) ? ACORN_SYNC_ROLE : getenv( 'ACORN_SYNC_ROLE' );
        return strtoupper( trim( (string) $role ) ) === 'LOCAL';
    }

    private static function find_section( string $slug ) : ?WP_Post {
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
    private static function saved( string $feature, string $slug ) : ?array {
        $base = self::dir() . "$feature/sections/$slug";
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
                throw new RuntimeException( "Global Section \"{$m[1]}\" is missing. Restore it first." );
            }
            return (string) $section->ID;
        }, $content );
    }

    /* ------------------------------------------------------------------ save and restore */

    /** Writes each section that exists to its files. One that's gone keeps its last saved files. */
    public static function save( ?string $only = null ) : array {
        $log = [];
        foreach ( self::features() as $name => $feature ) {
            if ( $only !== null && $only !== $name ) {
                continue;
            }
            foreach ( $feature['sections'] as $slug ) {
                $post = self::find_section( $slug );
                if ( ! $post ) {
                    $log[] = "$slug: not in the database, saved files kept";
                    continue;
                }
                $files = self::export( $post );
                if ( $files === self::saved( $name, $slug ) ) {
                    $log[] = "$slug: already up to date";
                    continue;
                }
                $dir = self::dir() . "$name/sections";
                if ( ! wp_mkdir_p( $dir ) ) {
                    throw new RuntimeException( "Can't create $dir" );
                }
                foreach ( $files as $ext => $body ) {
                    if ( file_put_contents( "$dir/$slug.$ext", $body, LOCK_EX ) !== strlen( $body ) ) {
                        throw new RuntimeException( "Can't write $dir/$slug.$ext" );
                    }
                }
                $log[] = "$slug: saved";
            }
        }
        return $log;
    }

    /** Adds missing sections from their files; with $replace, also overwrites the ones that exist. */
    public static function restore( ?string $only = null, bool $replace = false ) : array {
        $log = [];
        foreach ( self::features() as $name => $feature ) {
            if ( $only === null ? ! $feature['enabled'] : $only !== $name ) {
                continue;
            }
            foreach ( $feature['sections'] as $slug ) {
                $saved = self::saved( $name, $slug );
                $post  = self::find_section( $slug );
                if ( ! $saved ) {
                    $log[] = "$slug: nothing saved yet";
                } elseif ( $post && ! $replace ) {
                    $log[] = "$slug: already in the database, left alone";
                } else {
                    self::write_section( $slug, $saved, $post );
                    $log[] = "$slug: " . ( $post ? 'replaced' : 'added' );
                }
            }
        }
        return $log;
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

        foreach ( (array) $data->meta as $key => $values ) {
            delete_post_meta( $id, $key );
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
            return new WP_Error( 'acorn_dev_features', 'In-development work could not be saved, so the pull was not started. ' . $e->getMessage(), [ 'status' => 500 ] );
        }
        return $response;
    }

    /** After a database swap. Runs inside Acorn Sync's request, so nothing may escape. */
    public static function after_sync() : void {
        if ( ! self::is_local() ) {
            return;
        }
        try {
            $log = self::restore();
        } catch ( Throwable $e ) {
            $log = [ 'Restore stopped: ' . $e->getMessage() ];
        }
        update_option( 'acorn_dev_features_log', [ 'time' => time(), 'log' => $log ], false );
    }

    /* ------------------------------------------------------------------ new landing page */

    /** A draft landing page for an industry. Returns its ID. */
    public static function create_landing_page( string $industry, string $headline = '' ) : int {
        $industry = trim( str_replace( [ '[', ']', '"', '{', '}' ], '', wp_strip_all_tags( $industry ) ) );
        if ( $industry === '' ) {
            throw new RuntimeException( 'Type an industry.' );
        }
        $layout = self::dir() . 'landing-pages/layouts/industry.html';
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

    /* ------------------------------------------------------------------ admin page */

    public static function add_page() : void {
        add_submenu_page( Acorn_Lander::ADMIN_MENU, 'In Development', 'In Development', self::CAPABILITY, self::PAGE, [ self::class, 'render' ] );
    }

    private static function page_url() : string {
        return admin_url( 'admin.php?page=' . self::PAGE );
    }

    public static function handle() : void {
        if ( ! current_user_can( self::CAPABILITY ) ) {
            wp_die( 'You are not allowed to do that.', 403 );
        }
        check_admin_referer( self::ACTION );

        $do      = sanitize_key( $_POST['do'] ?? '' );
        $feature = sanitize_key( $_POST['feature'] ?? '' );
        $go      = self::page_url();
        try {
            if ( $do === 'create' ) {
                $id  = self::create_landing_page( sanitize_text_field( wp_unslash( $_POST['industry'] ?? '' ) ), sanitize_text_field( wp_unslash( $_POST['headline'] ?? '' ) ) );
                $go  = get_edit_post_link( $id, 'raw' );
                $log = [];
            } elseif ( ! isset( self::features()[ $feature ] ) ) {
                throw new RuntimeException( 'Unknown feature.' );
            } elseif ( $do === 'save' && self::is_local() ) {
                $log = self::save( $feature );
            } elseif ( $do === 'restore' || $do === 'replace' ) {
                $log = self::restore( $feature, $do === 'replace' );
            } else {
                throw new RuntimeException( 'Unknown action.' );
            }
        } catch ( Throwable $e ) {
            $log = [ 'Error: ' . $e->getMessage() ];
        }
        if ( $log ) {
            set_transient( self::ACTION . get_current_user_id(), $log, MINUTE_IN_SECONDS );
        }
        wp_safe_redirect( $go );
        exit;
    }

    private static function button( string $feature, string $do, string $label, string $confirm = '' ) : string {
        return '<form method="post" action="' . esc_url( admin_url( 'admin-post.php' ) ) . '" style="display:inline-block;margin:0 6px 0 0"'
            . ( $confirm ? ' onsubmit="return confirm(' . esc_attr( wp_json_encode( $confirm ) ) . ')"' : '' ) . '>'
            . wp_nonce_field( self::ACTION, '_wpnonce', true, false )
            . '<input type="hidden" name="action" value="' . esc_attr( self::ACTION ) . '"><input type="hidden" name="feature" value="' . esc_attr( $feature ) . '">'
            . '<button class="button" name="do" value="' . esc_attr( $do ) . '">' . esc_html( $label ) . '</button></form>';
    }

    public static function render() : void {
        $log = get_transient( self::ACTION . get_current_user_id() );
        delete_transient( self::ACTION . get_current_user_id() );
        $last = get_option( 'acorn_dev_features_log' );

        echo '<div class="wrap"><h1>In Development</h1>';
        if ( $log ) {
            echo '<div class="notice notice-info"><p>' . implode( '<br>', array_map( 'esc_html', (array) $log ) ) . '</p></div>';
        }

        echo '<h2>New industry page</h2><p>Creates a draft with the standard layout and opens it. The project grid is filled from that industry\'s spotlights. The industry is added as a category if it isn\'t one yet.</p>';
        echo '<form method="post" action="' . esc_url( admin_url( 'admin-post.php' ) ) . '">' . wp_nonce_field( self::ACTION, '_wpnonce', true, false );
        echo '<input type="hidden" name="action" value="' . esc_attr( self::ACTION ) . '">';
        echo '<p><label>Industry<br><input class="regular-text" name="industry" list="acorn-industries" required></label></p><datalist id="acorn-industries">';
        foreach ( get_terms( [ 'taxonomy' => 'category', 'hide_empty' => false, 'fields' => 'names' ] ) as $name ) {
            echo '<option value="' . esc_attr( html_entity_decode( $name, ENT_QUOTES, 'UTF-8' ) ) . '">';
        }
        echo '</datalist><p><label>Headline (optional)<br><input class="large-text" style="max-width:600px" name="headline"></label></p>';
        echo '<p><button class="button button-primary" name="do" value="create">Create draft</button></p></form>';

        Acorn_Templates::render_overview();

        echo '<h2>Saved work</h2><p>Global Sections kept as files in this plugin. They\'re saved when a database pull starts, and missing ones are added back after it.</p>';
        foreach ( self::features() as $name => $feature ) {
            echo '<h3>' . esc_html( $feature['label'] ) . ( $feature['enabled'] ? '' : ' (off: not restored after a pull)' ) . '</h3><table class="widefat striped" style="max-width:800px;margin-bottom:10px"><tbody>';
            foreach ( $feature['sections'] as $slug ) {
                $post   = self::find_section( $slug );
                $saved  = self::saved( $name, $slug );
                $status = ! $post ? ( $saved ? 'Saved, missing from the database' : 'Not found' )
                    : ( ! $saved ? 'Not saved yet' : ( $saved === self::export( $post ) ? 'Saved' : 'Database and saved copy differ' ) );
                echo '<tr><td>' . ( $post ? '<a href="' . esc_url( get_edit_post_link( $post->ID ) ) . '">' . esc_html( $post->post_title ) . '</a>' : esc_html( $slug ) ) . '</td><td>' . esc_html( $status ) . '</td></tr>';
            }
            echo '</tbody></table>'; // phpcs:disable WordPress.Security.EscapeOutput -- escaped in button()
            echo self::is_local() ? self::button( $name, 'save', 'Save to files' ) : '';
            echo self::button( $name, 'restore', 'Restore missing' );
            echo self::button( $name, 'replace', 'Replace with saved copy', 'Overwrite these Global Sections with the saved copies?' );
            // phpcs:enable
        }
        if ( is_array( $last ) ) {
            echo '<h3>After the last sync (' . esc_html( wp_date( 'M j, g:i a', $last['time'] ) ) . ')</h3><p>' . implode( '<br>', array_map( 'esc_html', $last['log'] ) ) . '</p>';
        }
        echo '</div>';
    }
}
