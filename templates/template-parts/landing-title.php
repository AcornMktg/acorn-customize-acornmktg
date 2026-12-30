<?php
/**
 * Landing page title: a category pill and tag pills above the h1.
 *
 * The category pill shows the page's first category (alphabetical) and links to the Project
 * Spotlights in any of the page's categories, sub-categories included: the same link as the
 * "{category} Agency Spotlights" button. No published spotlight in them: the pill is plain text.
 *
 * $args['headline'] replaces the page title in the h1; the page title then sits above it as a small label.
 *
 * @package acorn-site-customizations
 */
$post_id    = get_queried_object_id();
$title      = get_the_title( $post_id );
$headline   = trim( (string) ( $args['headline'] ?? '' ) );
$spotlights = class_exists( 'Acorn_Lander_Functions' ) ? Acorn_Lander_Functions::get_category_spotlights( $post_id ) : null;
$category   = $spotlights ? $spotlights['terms'][0] : null;
$tags       = get_the_terms( $post_id, 'post_tag' );
$tags       = is_wp_error( $tags ) ? false : $tags;


if ( $title || $headline || $category || $tags ) : ?>
    <div class="acorn-lander-title-and-links">
        <?php if ( $category || $tags ) : ?>
            <ul class="title-pills">
                <?php if ( $category ) : ?>
                    <li class="categories">
                        <ul class="categories-list">
                            <li class="category-item">
                                <?php if ( $spotlights['url'] ) : ?>
                                    <a href="<?php echo esc_url( $spotlights['url'] ); ?>" class="acorn-lander-category-link">
                                        <?php echo esc_html( $category->name ); ?>
                                    </a>
                                <?php else : ?>
                                    <span class="acorn-lander-category-link"><?php echo esc_html( $category->name ); ?></span>
                                <?php endif; ?>
                            </li>
                        </ul>
                    </li>
                <?php endif; ?>
                <?php if ( $tags ) : ?>
                    <li class="tags">
                        <ul class="tags-list">
                            <?php foreach ( $tags as $tag ) : ?>
                                <li class="tag-item">
                                    <a href="<?php echo esc_url( get_term_link( $tag ) ); ?>" class="acorn-lander-tag-link">
                                        <?php echo esc_html( $tag->name ); ?>
                                    </a>
                                </li>
                            <?php endforeach; ?>
                        </ul>
                    </li>
                <?php endif; ?>
            </ul>
        <?php endif; ?>

        <?php if ( $headline && $title ) : ?>
            <p class="acorn-eyebrow"><?php echo esc_html( html_entity_decode( $title, ENT_QUOTES, 'UTF-8' ) ); ?></p>
        <?php endif; ?>
        <?php if ( $headline || $title ) : ?>
            <h1 class="acorn-lander-title"><?php echo esc_html( $headline ?: html_entity_decode( $title, ENT_QUOTES, 'UTF-8' ) ); ?></h1>
        <?php endif; ?>
    </div>
<?php endif; ?>
