<?php
/**
 * Acorn_Template_Admin
 *
 * The Theme Templates screen: each post type with its Global Sections and an Add menu. On LOCAL it also shows how
 * each section compares with DEVELOPMENT (asked through Acorn Sync) and whether a pull keeps this site's version.
 *
 * @package acorn-site-customizations
 */
if ( ! defined( 'ABSPATH' ) ) {
	exit; // if accessed directly
}

class Acorn_Template_Admin {

    const PAGE   = 'acorn-theme-templates';
    const ACTION = 'acorn_theme_templates';
    const KEEP   = 'acorn_theme_templates_keep';

    const SLOT_LABELS = [
        'header'         => 'Header',
        'before-content' => 'Before content',
        'after-content'  => 'After content',
        'footer'         => 'Footer',
        'archive'        => 'Listing page',
    ];

    public static function run() : void {
        add_action( 'admin_menu', [ self::class, 'add_page' ], 12 );
        add_action( 'admin_enqueue_scripts', [ self::class, 'enqueue' ] );
        add_action( 'admin_post_' . self::ACTION, [ self::class, 'handle' ] );
        add_action( 'wp_ajax_' . self::KEEP, [ self::class, 'ajax_keep' ] );
    }

    public static function add_page() : void {
        add_submenu_page( Acorn_Lander::ADMIN_MENU, 'Theme Templates', 'Theme Templates', Acorn_Template_Files::CAPABILITY, self::PAGE, [ self::class, 'render' ] );
    }

    /** The screen can compare: this is LOCAL and Acorn Sync is on. */
    private static function can_compare() : bool {
        return Acorn_Template_Files::is_local() && class_exists( 'Acorn_Sync_Guard', false );
    }

    public static function enqueue() : void {
        if ( ( $_GET['page'] ?? '' ) !== self::PAGE ) {
            return;
        }
        foreach ( [ 'css', 'js' ] as $ext ) {
            $url     = plugins_url( "assets/theme-templates.$ext", ACORN_LANDER_FILE );
            $version = (string) filemtime( plugin_dir_path( ACORN_LANDER_FILE ) . "assets/theme-templates.$ext" );
            $ext === 'css' ? wp_enqueue_style( self::PAGE, $url, [], $version ) : wp_enqueue_script( self::PAGE, $url, [], $version, true );
        }
        wp_localize_script( self::PAGE, 'acornThemeTemplates', [
            'compare'   => self::can_compare() ? esc_url_raw( add_query_arg( 'type', Acorn_Templates::SECTION, rest_url( 'acorn-sync/v1/local/posts/compare' ) ) ) : '',
            'restNonce' => wp_create_nonce( 'wp_rest' ),
            'ajax'      => admin_url( 'admin-ajax.php' ),
            'keep'      => self::KEEP,
            'keepNonce' => wp_create_nonce( self::KEEP ),
        ] );
    }

    /* ------------------------------------------------------------------ actions */

    public static function ajax_keep() : void {
        check_ajax_referer( self::KEEP );
        if ( ! current_user_can( Acorn_Template_Files::CAPABILITY ) || ! Acorn_Template_Files::is_local() ) {
            wp_send_json_error( 'You can only change this on the local site.', 403 );
        }
        $slug = sanitize_title( wp_unslash( $_POST['slug'] ?? '' ) );
        try {
            ( $_POST['on'] ?? '' ) === '1' ? Acorn_Template_Files::keep( $slug ) : Acorn_Template_Files::forget( $slug );
        } catch ( Throwable $e ) {
            wp_send_json_error( $e->getMessage(), 500 );
        }
        wp_send_json_success();
    }

    public static function handle() : void {
        if ( ! current_user_can( Acorn_Template_Files::CAPABILITY ) ) {
            wp_die( 'You are not allowed to do that.', 403 );
        }
        check_admin_referer( self::ACTION );
        $go = admin_url( 'admin.php?page=' . self::PAGE );
        try {
            if ( isset( $_POST['add'] ) ) {
                [ $type, $slot ] = array_pad( explode( '|', sanitize_text_field( wp_unslash( $_POST['add'] ) ), 2 ), 2, '' );
                $go = get_edit_post_link( self::add_section( $type, $slot ), 'raw' );
            } elseif ( isset( $_POST['restore'] ) ) {
                $slug = sanitize_title( wp_unslash( $_POST['restore'] ) );
                set_transient( self::ACTION . get_current_user_id(), $slug . ': ' . Acorn_Template_Files::restore( $slug ), MINUTE_IN_SECONDS );
            } elseif ( isset( $_POST['industry'] ) ) {
                $go = get_edit_post_link( Acorn_Template_Files::create_landing_page( sanitize_text_field( wp_unslash( $_POST['industry'] ) ), sanitize_text_field( wp_unslash( $_POST['headline'] ?? '' ) ) ), 'raw' );
            }
        } catch ( Throwable $e ) {
            set_transient( self::ACTION . get_current_user_id(), 'Error: ' . $e->getMessage(), MINUTE_IN_SECONDS );
        }
        wp_safe_redirect( $go );
        exit;
    }

    /** A draft Global Section already named for its slot, so it works as soon as it's published. Kept through a pull from the start. */
    public static function add_section( string $type, string $slot ) : int {
        $object = get_post_type_object( $type );
        if ( ! $object || ! isset( self::SLOT_LABELS[ $slot ] ) || ! post_type_exists( Acorn_Templates::SECTION ) ) {
            throw new RuntimeException( 'That template can\'t be added.' );
        }
        $name  = Acorn_Templates::name( $type, $slot );
        $title = $object->labels->singular_name . ' ' . self::SLOT_LABELS[ $slot ];
        for ( $n = 1, $slug = $name; Acorn_Template_Files::find_section( $slug ) || in_array( $slug, Acorn_Template_Files::kept(), true ); ) {
            $slug = $name . '-' . ++$n;
        }
        $id = wp_insert_post( [
            'post_type'   => Acorn_Templates::SECTION,
            'post_status' => 'draft',
            'post_title'  => $title . ( $n > 1 ? " $n" : '' ),
            'post_name'   => $slug,
        ], true );
        if ( is_wp_error( $id ) ) {
            throw new RuntimeException( $id->get_error_message() );
        }
        if ( Acorn_Template_Files::is_local() ) {
            Acorn_Template_Files::keep( $slug );
        }
        return $id;
    }

    /* ------------------------------------------------------------------ screen */

    private static function form( string $inside, string $class = '' ) : string {
        return '<form method="post" action="' . esc_url( admin_url( 'admin-post.php' ) ) . '" class="' . esc_attr( $class ) . '">'
            . wp_nonce_field( self::ACTION, '_wpnonce', true, false ) . '<input type="hidden" name="action" value="' . esc_attr( self::ACTION ) . '">' . $inside . '</form>';
    }

    /** One section. $post is null when only its saved files exist. */
    private static function row( string $slug, ?WP_Post $post, string $where ) : string {
        $kept  = in_array( $slug, Acorn_Template_Files::kept(), true );
        $title = $post ? get_the_title( $post ) : $slug;
        $html  = '<tr data-slug="' . esc_attr( $slug ) . '"><td>' . ( $post ? '<a class="row-title" href="' . esc_url( get_edit_post_link( $post->ID ) ) . '">' . esc_html( html_entity_decode( $title, ENT_QUOTES, 'UTF-8' ) ) . '</a>' : esc_html( $title ) );
        if ( $post && $post->post_status !== 'publish' ) {
            $html .= ' <strong>&mdash; ' . esc_html( get_post_status_object( $post->post_status )->label ?? $post->post_status ) . '</strong>';
        }
        if ( $kept && Acorn_Template_Files::is_stale( $slug ) ) {
            $html .= '<br>' . esc_html( $post ? 'The saved copy is different.' : 'Only the saved copy is left.' ) . ' '
                . self::form( '<button class="button-link" name="restore" value="' . esc_attr( $slug ) . '">Use the saved copy</button>', 'acorn-tt-inline' );
        }
        $html .= '</td><td>' . esc_html( $where ) . '</td>';
        if ( Acorn_Template_Files::is_local() ) {
            $html .= '<td class="acorn-tt-state">' . ( self::can_compare() ? 'Checking&hellip;' : '&mdash;' ) . '</td>'
                . '<td><label><input type="checkbox" class="acorn-tt-keep"' . checked( $kept, true, false ) . '> Keep my version</label></td>';
        }
        return $html . '</tr>';
    }

    private static function table( string $rows ) : string {
        return '<table class="widefat striped"><thead><tr><th>Section</th><th>Where it shows</th>'
            . ( Acorn_Template_Files::is_local() ? '<th>Compared with dev</th><th>When you pull</th>' : '' )
            . '</tr></thead><tbody>' . $rows . '</tbody></table>';
    }

    /** What to show in "Where it shows". A second header or footer is a choice on each page, not shown everywhere. */
    private static function where( string $type, string $slot, string $slug ) : string {
        $choice = in_array( $slot, Acorn_Templates::FRAME, true ) && str_replace( '_', '-', $slug ) !== Acorn_Templates::name( $type, $slot );
        return self::SLOT_LABELS[ $slot ] . ( $choice ? ' (pick it on a page)' : '' );
    }

    public static function render() : void {
        $notice = get_transient( self::ACTION . get_current_user_id() );
        delete_transient( self::ACTION . get_current_user_id() );
        $last = get_option( Acorn_Template_Files::LOG );

        $sections = array_fill_keys( Acorn_Template_Files::kept(), null );
        foreach ( get_posts( [ 'post_type' => Acorn_Templates::SECTION, 'post_status' => [ 'publish', 'draft', 'private', 'pending', 'future' ], 'numberposts' => -1 ] ) as $post ) {
            if ( $post->post_name !== '' ) {
                $sections[ $post->post_name ] = $post;
            }
        }
        ksort( $sections, SORT_NATURAL );

        // phpcs:disable WordPress.Security.EscapeOutput -- escaped where each piece is built
        echo '<div class="wrap acorn-tt"><h1>Theme Templates</h1>';
        if ( $notice ) {
            echo '<div class="notice notice-info"><p>' . esc_html( $notice ) . '</p></div>';
        }
        if ( self::can_compare() ) {
            echo '<p>A pull replaces your Global Sections with dev\'s. Tick <strong>Keep my version</strong> to put yours back afterwards. <button type="button" class="button acorn-tt-check">Check dev again</button></p>'
                . '<div class="notice notice-warning inline acorn-tt-error" hidden><p></p></div>';
        }

        $rest = $sections;
        foreach ( Acorn_Templates::managed_types( array_map( 'strval', array_keys( $sections ) ) ) as $type ) {
            $rows = $menu = '';
            foreach ( self::SLOT_LABELS as $slot => $label ) {
                if ( $slot === 'archive' && ( ! $type->has_archive || $type->name === 'post' ) ) {
                    continue;
                }
                $menu .= '<button name="add" value="' . esc_attr( $type->name . '|' . $slot ) . '">' . esc_html( $label ) . '</button>';
                foreach ( $sections as $slug => $post ) {
                    if ( Acorn_Templates::slot_of( $type->name, (string) $slug ) === $slot ) {
                        $rows .= self::row( (string) $slug, $post, self::where( $type->name, $slot, (string) $slug ) );
                        unset( $rest[ $slug ] );
                    }
                }
            }
            echo '<section class="acorn-tt-type" data-name="' . esc_attr( Acorn_Templates::name( $type->name, '' ) ) . '"><div class="acorn-tt-head"><h2>' . esc_html( $type->labels->name ) . '</h2>'
                . '<details class="acorn-tt-add"><summary class="button">Add</summary>' . self::form( $menu, 'acorn-tt-menu' ) . '</details>';
            if ( $type->name === 'acorn_landing_page' ) {
                echo self::new_page_form();
            }
            echo '</div>' . ( $rows ? '' : '<p class="acorn-tt-none">No templates yet.</p>' ) . '<div' . ( $rows ? '' : ' hidden' ) . '>' . self::table( $rows ) . '</div></section>';
        }

        if ( $rest ) {
            $rows = '';
            $kept = array_intersect_key( $rest, array_flip( Acorn_Template_Files::kept() ) );
            foreach ( $kept + $rest as $slug => $post ) {
                $rows .= self::row( (string) $slug, $post, 'Set in the section or on a page' );
            }
            echo '<details class="acorn-tt-other"' . ( $kept ? ' open' : '' ) . '><summary><h2>Other Global Sections</h2></summary>' . self::table( $rows ) . '</details>';
        }
        if ( is_array( $last ) ) {
            echo '<h2>After the last pull (' . esc_html( wp_date( 'M j, g:i a', $last['time'] ) ) . ')</h2><p>' . implode( '<br>', array_map( 'esc_html', $last['log'] ) ) . '</p>';
        }
        echo '</div>';
        // phpcs:enable
    }

    private static function new_page_form() : string {
        $options = '';
        foreach ( get_terms( [ 'taxonomy' => 'category', 'hide_empty' => false, 'fields' => 'names' ] ) as $name ) {
            $options .= '<option value="' . esc_attr( html_entity_decode( $name, ENT_QUOTES, 'UTF-8' ) ) . '">';
        }
        return '<details class="acorn-tt-add"><summary class="button">New industry page</summary>' . self::form(
            '<p><label>Industry<br><input class="widefat" name="industry" list="acorn-industries" required></label></p><datalist id="acorn-industries">' . $options . '</datalist>'
            . '<p><label>Headline (optional)<br><input class="widefat" name="headline"></label></p>'
            . '<p><button class="button button-primary">Create draft</button></p>',
            'acorn-tt-panel'
        ) . '</details>';
    }
}
