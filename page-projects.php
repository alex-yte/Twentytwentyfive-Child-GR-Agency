<?php get_header(); ?>



<main class="projects-container">
    <h1><?php the_title(); ?></h1>

    <div class="projects-grid">
        <?php
        $args = array(
            'post_type'      => 'projects',
            'posts_per_page' => -1,
            'orderby'        => 'date',
            'order'          => 'DESC',
        );

        $projects_query = new WP_Query( $args );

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
            }
            wp_reset_postdata();
        } else {
            echo '<div class="projects-empty">Проектов не найдено</div>';
        }
        ?>
    </div>
</main>

<?php get_footer(); ?>
