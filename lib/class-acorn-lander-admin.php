<?php
/**
 * Acorn_Lander_Admin
 *
 * Minimal custom fields engine: meta boxes, media picker and saving for the
 * 'meta' fields defined on each post type. Only loaded when is_admin().
 *
 * Supported field types: pdf and image (attachment ID, picked from the media library), spotlight (Agency Spotlight ID), text.
 * To add a type: add render_{type}_field() here and a case in the parent's
 * get_meta_type() / sanitize_field().
 *
 * @package acorn-site-customizations
 */
if ( ! defined( 'ABSPATH' ) ) {
	exit; // if accessed directly
}

class Acorn_Lander_Admin extends Acorn_Lander_Functions {

    const NONCE = 'acorn_lander_fields_nonce';
    const INPUT = 'acorn_lander_fields';

    protected function add_hooks() : void {
        parent::add_hooks();
        add_action( 'add_meta_boxes', [ $this, 'add_meta_boxes' ] );
        add_action( 'save_post', [ $this, 'save_fields' ], 10, 2 );
        add_action( 'admin_enqueue_scripts', [ $this, 'enqueue_assets' ] );
        add_action( 'admin_init', [ $this, 'create_default_terms' ] ); // after the taxonomies are registered on init

        // One "Acorn Customizations" menu: our post types, then their taxonomies.
        // Priority 9 so the parent exists before WP adds the post type submenus (priority 10).
        add_action( 'admin_menu', [ $this, 'add_admin_menu' ], 9 );
        add_action( 'admin_menu', [ $this, 'add_taxonomy_submenus' ], 11 );
        add_filter( 'parent_file', [ $this, 'highlight_menu' ] );
        // Acorn Sync puts its page in our menu (it makes its own top-level one when no plugin answers).
        add_filter( 'acorn_customizations_menu', fn() => Acorn_Lander::ADMIN_MENU );
    }

    /**
     * Create any of the taxonomies' 'default_terms' (lib/class-acorn-config.php) that don't exist.
     */
    public function create_default_terms() : void {
        foreach ( $this->taxonomies as $config ) {
            if ( empty( $config['default_terms'] ) ) {
                continue;
            }
            $existing = get_terms( [ 'taxonomy' => $config['slug'], 'hide_empty' => false, 'fields' => 'slugs' ] );
            if ( is_wp_error( $existing ) ) {
                continue;
            }
            foreach ( array_diff_key( $config['default_terms'], array_flip( $existing ) ) as $slug => $name ) {
                $result = wp_insert_term( $name, $config['slug'], [ 'slug' => $slug ] );
                if ( is_wp_error( $result ) && $result->get_error_code() !== 'term_exists' ) {
                    error_log( "Acorn_Lander: could not create the {$config['slug']} term $slug: " . $result->get_error_message() );
                }
            }
        }
    }

    public function add_admin_menu() : void {
        add_menu_page(
            __( 'Acorn Customizations', 'acorn-site-customizations' ),
            __( 'Acorn Customizations', 'acorn-site-customizations' ),
            'edit_posts',
            Acorn_Lander::ADMIN_MENU,
            '',
            $this->get_menu_icon(),
            21 // just below Pages
        );
    }

    /**
     * Taxonomies of post types that live under our menu don't get a submenu automatically.
     */
    public function add_taxonomy_submenus() : void {
        foreach ( $this->taxonomies as $config ) {
            $taxonomy = get_taxonomy( $config['slug'] );
            if ( ! $taxonomy || ! $taxonomy->show_ui ) {
                continue;
            }
            add_submenu_page(
                Acorn_Lander::ADMIN_MENU,
                $taxonomy->labels->name,
                $taxonomy->labels->name,
                $taxonomy->cap->manage_terms,
                $this->get_taxonomy_menu_slug( $config )
            );
        }
    }

    /**
     * Keep our menu open, with the right item highlighted, on our post type and term screens.
     */
    public function highlight_menu( $parent_file ) {
        global $submenu_file;
        $screen = get_current_screen();
        // WordPress points a post type's list screen at its own top-level menu, even when it lives under ours.
        if ( $screen && in_array( $screen->base, [ 'edit', 'post' ], true ) && in_array( $screen->post_type, array_column( $this->post_types, 'slug' ), true ) ) {
            $submenu_file = 'edit.php?post_type=' . $screen->post_type; // phpcs:ignore WordPress.WP.GlobalVariablesOverride
            return Acorn_Lander::ADMIN_MENU;
        }
        if ( ! $screen || ! in_array( $screen->base, [ 'edit-tags', 'term' ], true ) ) {
            return $parent_file;
        }
        foreach ( $this->taxonomies as $config ) {
            if ( $screen->taxonomy === $config['slug'] ) {
                $submenu_file = $this->get_taxonomy_menu_slug( $config ); // phpcs:ignore WordPress.WP.GlobalVariablesOverride
                return Acorn_Lander::ADMIN_MENU;
            }
        }
        return $parent_file;
    }

    protected function get_taxonomy_menu_slug( array $config ) : string {
        $post_type = $config['object_type'][0] ?? '';
        return 'edit-tags.php?taxonomy=' . $config['slug'] . ( $post_type ? '&post_type=' . $post_type : '' );
    }

    /**
     * Acorn icon (traced from the site favicon) as a data URI; WP recolors it to match the admin scheme.
     */
    protected function get_menu_icon() : string {
        $file = plugin_dir_path( ACORN_LANDER_FILE ) . 'assets/acorn-icon.svg';
        $svg  = is_readable( $file ) ? file_get_contents( $file ) : '';
        return $svg ? 'data:image/svg+xml;base64,' . base64_encode( $svg ) : 'dashicons-admin-page';
    }

    public function add_meta_boxes( string $post_type ) : void {
        if ( ! $this->get_fields( $post_type ) ) {
            return;
        }
        add_meta_box(
            'acorn-lander-fields',
            __( 'Details', 'acorn-site-customizations' ),
            [ $this, 'render_meta_box' ],
            $post_type,
            'side',
            'high'
        );
    }

    public function render_meta_box( WP_Post $post ) : void {
        wp_nonce_field( self::NONCE, self::NONCE );

        foreach ( $this->get_fields( $post->post_type ) as $key => $field ) {
            $method = 'render_' . $field['type'] . '_field';
            if ( method_exists( $this, $method ) ) {
                $this->$method( $post, $key, $field );
            }
        }
    }

    protected function render_pdf_field( WP_Post $post, string $key, array $field ) : void {
        $id   = (int) get_post_meta( $post->ID, $key, true );
        $url  = $id ? wp_get_attachment_url( $id ) : '';
        $file = $id ? get_attached_file( $id ) : '';
        $name = $file ? wp_basename( $file ) : '';
        if ( ! $url ) {
            $id = 0; // attachment was deleted
        }
        ?>
        <div class="acorn-pdf-field"
             data-title="<?php echo esc_attr( sprintf( __( 'Choose %s', 'acorn-site-customizations' ), $field['label'] ) ); ?>"
             data-button="<?php esc_attr_e( 'Use this PDF', 'acorn-site-customizations' ); ?>">
            <p><strong><?php echo esc_html( $field['label'] ); ?></strong></p>
            <input type="hidden" class="acorn-pdf-id"
                   name="<?php echo esc_attr( self::INPUT . '[' . $key . ']' ); ?>"
                   value="<?php echo $id ? esc_attr( $id ) : ''; ?>">
            <p class="acorn-pdf-name"><?php if ( $id ) : ?><a href="<?php echo esc_url( $url ); ?>" target="_blank"><?php echo esc_html( $name ); ?></a><?php endif; ?></p>
            <p>
                <button type="button" class="button acorn-pdf-select"><?php esc_html_e( 'Select PDF', 'acorn-site-customizations' ); ?></button>
                <button type="button" class="button-link button-link-delete acorn-pdf-remove" <?php echo $id ? '' : 'hidden'; ?>><?php esc_html_e( 'Remove', 'acorn-site-customizations' ); ?></button>
            </p>
        </div>
        <?php
    }

    protected function render_image_field( WP_Post $post, string $key, array $field ) : void {
        $id    = (int) get_post_meta( $post->ID, $key, true );
        $image = $id ? wp_get_attachment_image( $id, 'medium', false, [ 'style' => 'max-width:100%;height:auto' ] ) : '';
        ?>
        <div class="acorn-pdf-field" data-type="image"
             data-title="<?php echo esc_attr( sprintf( __( 'Choose %s', 'acorn-site-customizations' ), $field['label'] ) ); ?>"
             data-button="<?php esc_attr_e( 'Use this photo', 'acorn-site-customizations' ); ?>">
            <p><strong><?php echo esc_html( $field['label'] ); ?></strong></p>
            <input type="hidden" class="acorn-pdf-id"
                   name="<?php echo esc_attr( self::INPUT . '[' . $key . ']' ); ?>"
                   value="<?php echo $image ? esc_attr( $id ) : ''; ?>">
            <p class="acorn-pdf-name"><?php echo $image; // phpcs:ignore WordPress.Security.EscapeOutput ?></p>
            <p>
                <button type="button" class="button acorn-pdf-select"><?php esc_html_e( 'Select photo', 'acorn-site-customizations' ); ?></button>
                <button type="button" class="button-link button-link-delete acorn-pdf-remove" <?php echo $image ? '' : 'hidden'; ?>><?php esc_html_e( 'Remove', 'acorn-site-customizations' ); ?></button>
            </p>
            <?php if ( ! empty( $field['description'] ) ) : ?><p class="description"><?php echo esc_html( $field['description'] ); ?></p><?php endif; ?>
        </div>
        <?php
    }

    protected function render_spotlight_field( WP_Post $post, string $key, array $field ) : void {
        $input_id = 'acorn-field-' . sanitize_html_class( $key );
        $selected = (int) get_post_meta( $post->ID, $key, true );
        $options  = get_posts( [ 'post_type' => self::PROJECT_SPOTLIGHTS, 'post_status' => 'publish', 'numberposts' => -1, 'orderby' => 'title', 'order' => 'ASC' ] );
        ?>
        <p>
            <label for="<?php echo esc_attr( $input_id ); ?>"><strong><?php echo esc_html( $field['label'] ); ?></strong></label>
            <select class="widefat" id="<?php echo esc_attr( $input_id ); ?>" name="<?php echo esc_attr( self::INPUT . '[' . $key . ']' ); ?>">
                <option value=""><?php esc_html_e( 'None', 'acorn-site-customizations' ); ?></option>
                <?php foreach ( $options as $option ) : ?>
                    <option value="<?php echo (int) $option->ID; ?>" <?php selected( $selected, $option->ID ); ?>><?php echo esc_html( preg_replace( '/^(Project|Agency) Spotlight:\s*/i', '', get_the_title( $option ) ) ); ?></option>
                <?php endforeach; ?>
            </select>
        </p>
        <?php
    }

    protected function render_text_field( WP_Post $post, string $key, array $field ) : void {
        $input_id = 'acorn-field-' . sanitize_html_class( $key );
        ?>
        <p>
            <label for="<?php echo esc_attr( $input_id ); ?>"><strong><?php echo esc_html( $field['label'] ); ?></strong></label>
            <input type="text" class="widefat" id="<?php echo esc_attr( $input_id ); ?>"
                   name="<?php echo esc_attr( self::INPUT . '[' . $key . ']' ); ?>"
                   value="<?php echo esc_attr( get_post_meta( $post->ID, $key, true ) ); ?>">
        </p>
        <?php
    }

    public function save_fields( int $post_id, WP_Post $post ) : void {
        if ( ! isset( $_POST[ self::NONCE ] ) || ! wp_verify_nonce( sanitize_key( $_POST[ self::NONCE ] ), self::NONCE ) ) {
            return;
        }
        if ( ( defined( 'DOING_AUTOSAVE' ) && DOING_AUTOSAVE ) || wp_is_post_revision( $post_id ) ) {
            return;
        }
        if ( ! current_user_can( 'edit_post', $post_id ) ) {
            return;
        }

        $posted = isset( $_POST[ self::INPUT ] ) && is_array( $_POST[ self::INPUT ] ) ? wp_unslash( $_POST[ self::INPUT ] ) : [];

        foreach ( $this->get_fields( $post->post_type ) as $key => $field ) {
            $value = $this->sanitize_field( $field, $posted[ $key ] ?? '' );
            if ( $value === '' || $value === 0 ) {
                delete_post_meta( $post_id, $key );
            } else {
                update_post_meta( $post_id, $key, $value );
            }
        }
    }

    public function enqueue_assets( string $hook ) : void {
        if ( ! in_array( $hook, [ 'post.php', 'post-new.php' ], true ) ) {
            return;
        }
        $screen = get_current_screen();
        if ( ! $screen || ! $this->get_fields( $screen->post_type ) ) {
            return;
        }

        wp_enqueue_media();
        wp_enqueue_script(
            'acorn-lander-admin-fields',
            plugin_dir_url( ACORN_LANDER_FILE ) . 'assets/admin-fields.js',
            [ 'media-editor' ],
            $this->version,
            true
        );
    }
}
