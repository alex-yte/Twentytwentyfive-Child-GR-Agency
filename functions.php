<?php
//enque styles from parent theme
function my_theme_enqueue_styles() {
        $parent_style = 'twentytwentyfive-style'; // This is 'twentyfifteen-style' for the Twenty Fifteen theme.

        wp_enqueue_style( $parent_style, get_template_directory_uri() . '/style.css' );
        wp_enqueue_style( 'child-style',
            get_stylesheet_directory_uri() . '/style.css',
            array( $parent_style ),
            wp_get_theme()->get('Version')
        );
        wp_enqueue_style( 'child-responsive',
            get_stylesheet_directory_uri() . '/responsive.css',
            array( 'child-style' ),
            wp_get_theme()->get('Version')
        );
}
add_action( 'wp_enqueue_scripts', 'my_theme_enqueue_styles' );

// Enqueue AJAX script for projects sorting
function enqueue_projects_sort_script() {
    wp_enqueue_script(
        'projects-sort',
        get_stylesheet_directory_uri() . '/js/projects-sort.js',
        array( 'jquery' ),
        wp_get_theme()->get('Version'),
        true
    );

    wp_localize_script( 'projects-sort', 'projectsAjax', array(
        'ajaxurl' => admin_url( 'admin-ajax.php' ),
        'nonce'   => wp_create_nonce( 'projects_filter_nonce' )
    ) );
}
add_action( 'wp_enqueue_scripts', 'enqueue_projects_sort_script' );

// AJAX handler for filtering projects
function filter_projects_callback() {
    check_ajax_referer( 'projects_filter_nonce', 'nonce' );

    $sort = isset( $_POST['sort'] ) ? sanitize_text_field( $_POST['sort'] ) : 'default';
    $paged = isset( $_POST['paged'] ) ? intval( $_POST['paged'] ) : 1;

    $args = array(
        'post_type'      => 'projects',
        'posts_per_page' => 3,
        'paged'          => $paged,
    );

    // Build query based on sort option
    switch ( $sort ) {
        case 'date_new':
            $args['orderby'] = 'date';
            $args['order']   = 'DESC';
            break;
        case 'date_old':
            $args['orderby'] = 'date';
            $args['order']   = 'ASC';
            break;
        case 'cost_asc':
            $args['meta_key'] = '_project_cost';
            $args['orderby']  = 'meta_value_num';
            $args['order']    = 'ASC';
            break;
        case 'cost_desc':
            $args['meta_key'] = '_project_cost';
            $args['orderby']  = 'meta_value_num';
            $args['order']    = 'DESC';
            break;
        default: // По умолчанию
            $args['orderby'] = 'date';
            $args['order']   = 'DESC';
            break;
    }

    $projects_query = new WP_Query( $args );
    $html = '';

    if ( $projects_query->have_posts() ) {
        while ( $projects_query->have_posts() ) {
            $projects_query->the_post();
            $post_id = get_the_ID();

            // Get project data
            $cost = get_post_meta( $post_id, '_project_cost', true );
            $gallery_ids = get_post_meta( $post_id, '_project_gallery', true );
            $dev_time = get_post_meta( $post_id, '_project_development_time', true );

            // Get categories
            $categories = wp_get_post_terms( $post_id, 'project_category' );
            $category_name = ! empty( $categories ) && ! is_wp_error( $categories ) ? $categories[0]->name : '';

            // Get image - priority: featured image, then first gallery image
            $image_id = get_post_thumbnail_id( $post_id );
            if ( ! $image_id && ! empty( $gallery_ids ) ) {
                $ids = explode( ',', $gallery_ids );
                $image_id = ! empty( $ids[0] ) ? $ids[0] : false;
            }

            $image_url = $image_id ? wp_get_attachment_image_url( $image_id, 'medium' ) : '';
            $image_alt = $image_id ? get_post_meta( $image_id, '_wp_attachment_image_alt', true ) : '';

            ob_start();
            ?>
            <a href="<?php the_permalink(); ?>" class="project-card">
                <?php if ( $image_url ) : ?>
                    <img src="<?php echo esc_url( $image_url ); ?>" alt="<?php echo esc_attr( $image_alt ?: get_the_title() ); ?>" class="project-card-image">
                <?php else : ?>
                    <div class="project-card-image" style="background-color: #e9ecef;"></div>
                <?php endif; ?>

                <div class="project-card-content">
                    <h2 class="project-card-title"><?php the_title(); ?></h2>

                    <?php if ( $category_name ) : ?>
                        <span class="project-card-category"><?php echo esc_html( $category_name ); ?></span>
                    <?php endif; ?>

                    <?php if ( $cost ) : ?>
                        <div class="project-card-price"><?php echo esc_html( $cost ); ?> ₽</div>
                    <?php endif; ?>
                </div>
            </a>
            <?php
            $html .= ob_get_clean();
        }

        // Generate pagination HTML
        $pagination_args = array(
            'total'     => $projects_query->max_num_pages,
            'current'   => $paged,
            'format'    => '?paged=%#%',
            'type'      => 'list',
            'show_all'  => false,
            'end_size'  => 1,
            'mid_size'  => 2,
            'prev_next' => true,
            'prev_text' => __( '← Назад' ),
            'next_text' => __( 'Далее →' ),
        );
        $pagination_html = paginate_links( $pagination_args );

        wp_reset_postdata();
    } else {
        $html = '<div class="projects-empty">Проектов не найдено</div>';
        $pagination_html = '';
    }

    wp_send_json_success( array( 'html' => $html, 'pagination' => $pagination_html ) );
}
add_action( 'wp_ajax_filter_projects', 'filter_projects_callback' );
add_action( 'wp_ajax_nopriv_filter_projects', 'filter_projects_callback' );

// Register custom post type Projects
function register_projects_post_type() {
    $args = array(
        'label'               => 'Проекты',
        'public'              => true,
        'publicly_queryable'  => true,
        'show_ui'             => true,
        'show_in_menu'        => true,
        'query_var'           => true,
        'rewrite'             => array(
            'slug'       => 'projects',
            'with_front' => true
        ),
        'capability_type'     => 'post',
        'has_archive'         => true,
        'hierarchical'        => false,
        'menu_position'       => 5,
        'supports'            => array( 'title', 'editor', 'thumbnail' ),
    );
    register_post_type( 'projects', $args );
}
add_action( 'init', 'register_projects_post_type' );

// Register custom taxonomy for Projects
function register_projects_taxonomy() {
    $args = array(
        'label'             => 'Категории проектов',
        'public'            => true,
        'publicly_queryable'=> true,
        'hierarchical'      => true,
        'show_ui'           => true,
        'show_in_menu'      => true,
        'show_tagcloud'     => true,
        'rewrite'           => array(
            'slug'       => 'project-category',
            'with_front' => true
        ),
    );
    register_taxonomy( 'project_category', array( 'projects' ), $args );
}
add_action( 'init', 'register_projects_taxonomy' );

// Add default terms to project category taxonomy
function create_project_category_terms() {
    $terms = array(
        'разработка',
        'дизайн',
        'верстка',
        'маркетинг'
    );

    foreach ( $terms as $term ) {
        if ( ! term_exists( $term, 'project_category' ) ) {
            wp_insert_term( $term, 'project_category' );
        }
    }
}
add_action( 'init', 'create_project_category_terms' );
// Add custom meta boxes for Projects
function add_projects_meta_boxes() {
    add_meta_box(
        'project_cost',
        'Стоимость',
        'render_project_cost_field',
        'projects',
        'normal',
        'default'
    );

    add_meta_box(
        'project_gallery',
        'Галерея проекта',
        'render_project_gallery_field',
        'projects',
        'normal',
        'default'
    );

    add_meta_box(
        'project_development_time',
        'Время разработки',
        'render_project_development_time_field',
        'projects',
        'normal',
        'default'
    );
}
add_action( 'add_meta_boxes', 'add_projects_meta_boxes' );

// Render Cost field
function render_project_cost_field( $post ) {
    $cost = get_post_meta( $post->ID, '_project_cost', true );
    wp_nonce_field( 'save_project_meta', 'project_meta_nonce' );
    ?>
    <input type="number" id="project_cost" name="project_cost" value="<?php echo esc_attr( $cost ); ?>" placeholder="Введите стоимость" style="width: 100%; padding: 8px;" />
    <?php
}

// Render Gallery field
function render_project_gallery_field( $post ) {
    $gallery_ids = get_post_meta( $post->ID, '_project_gallery', true );
    wp_nonce_field( 'save_project_meta', 'project_meta_nonce' );
    ?>
    <div id="project_gallery_container">
        <div id="project_gallery_preview">
            <?php
            if ( ! empty( $gallery_ids ) ) {
                $ids = explode( ',', $gallery_ids );
                foreach ( $ids as $id ) {
                    $image = wp_get_attachment_image( $id, 'thumbnail' );
                    if ( $image ) {
                        echo '<div style="display: inline-block; margin: 5px; position: relative;"><img src="' . wp_get_attachment_image_url( $id, 'thumbnail' ) . '" /><button type="button" class="remove-gallery-image" data-id="' . $id . '" style="position: absolute; top: 0; right: 0; background: red; color: white; border: none; cursor: pointer; padding: 5px 10px;">✕</button></div>';
                    }
                }
            }
            ?>
        </div>
        <button type="button" id="project_gallery_button" class="button">Выбрать изображения</button>
        <input type="hidden" id="project_gallery" name="project_gallery" value="<?php echo esc_attr( $gallery_ids ); ?>" />
    </div>
    <script>
        jQuery(document).ready(function($) {
            var mediaFrame;

            $('#project_gallery_button').on('click', function(e) {
                e.preventDefault();
                if (mediaFrame) {
                    mediaFrame.open();
                    return;
                }

                mediaFrame = wp.media({
                    title: 'Выбрать изображения для галереи',
                    button: {
                        text: 'Выбрать'
                    },
                    multiple: true
                });

                mediaFrame.on('select', function() {
                    var selection = mediaFrame.state().get('selection');
                    var ids = [];
                    var previewHtml = '';
                    selection.each(function(attachment) {
                        var data = attachment.toJSON();
                        ids.push(data.id);
                        var thumb = (data.sizes && data.sizes.thumbnail) ? data.sizes.thumbnail.url : data.url;
                        previewHtml += '<div style="display: inline-block; margin: 5px; position: relative;">' +
                            '<img src="' + thumb + '" style="max-width:150px;display:block;" />' +
                            '<button type="button" class="remove-gallery-image" data-id="' + data.id + '" style="position: absolute; top: 0; right: 0; background: red; color: white; border: none; cursor: pointer; padding: 5px 10px;">✕</button>' +
                            '</div>';
                    });
                    $('input[name="project_gallery"]').val(ids.join(','));
                    $('#project_gallery_preview').html(previewHtml);
                });

                mediaFrame.open();
            });

            $(document).on('click', '.remove-gallery-image', function(e) {
                e.preventDefault();
                var id = $(this).data('id').toString();
                var current = $('input[name="project_gallery"]').val();
                var ids = current ? current.split(',') : [];
                ids = ids.filter(function(value) { return value && value !== id; });
                $('input[name="project_gallery"]').val(ids.join(','));
                $(this).parent().remove();
            });
        });
    </script>
    <?php
}

// Render Development Time field
function render_project_development_time_field( $post ) {
    $dev_time = get_post_meta( $post->ID, '_project_development_time', true );
    wp_nonce_field( 'save_project_meta', 'project_meta_nonce' );
    ?>
    <input type="text" id="project_development_time" name="project_development_time" value="<?php echo esc_attr( $dev_time ); ?>" placeholder="Например: 2 недели" style="width: 100%; padding: 8px;" />
    <?php
}

// Save custom meta fields
function save_projects_meta( $post_id ) {
    if ( ! isset( $_POST['project_meta_nonce'] ) || ! wp_verify_nonce( $_POST['project_meta_nonce'], 'save_project_meta' ) ) {
        return;
    }

    if ( defined( 'DOING_AUTOSAVE' ) && DOING_AUTOSAVE ) {
        return;
    }

    if ( ! current_user_can( 'edit_post', $post_id ) ) {
        return;
    }

    if ( isset( $_POST['project_cost'] ) ) {
        update_post_meta( $post_id, '_project_cost', sanitize_text_field( $_POST['project_cost'] ) );
    }

    if ( isset( $_POST['project_gallery'] ) ) {
        update_post_meta( $post_id, '_project_gallery', sanitize_text_field( $_POST['project_gallery'] ) );
    }

    if ( isset( $_POST['project_development_time'] ) ) {
        update_post_meta( $post_id, '_project_development_time', sanitize_text_field( $_POST['project_development_time'] ) );
    }
}
add_action( 'save_post_projects', 'save_projects_meta' );
