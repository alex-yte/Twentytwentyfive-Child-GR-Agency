<?php get_header(); ?>

<style>

</style>

<main class="project-single-container">
    <?php
    if ( have_posts() ) {
        while ( have_posts() ) {
            the_post();
            $post_id = get_the_ID();

            // Get project meta
            $cost = get_post_meta( $post_id, '_project_cost', true );
            $gallery_ids = get_post_meta( $post_id, '_project_gallery', true );
            $dev_time = get_post_meta( $post_id, '_project_development_time', true );
            $additional_details = get_field( 'additional_description', $post_id );

            // Get categories
            $categories = wp_get_post_terms( $post_id, 'project_category' );

            // Get featured image
            $image_id = get_post_thumbnail_id( $post_id );
            $image_url = $image_id ? wp_get_attachment_image_url( $image_id, 'full' ) : '';
            $image_alt = $image_id ? get_post_meta( $image_id, '_wp_attachment_image_alt', true ) : '';
            ?>

            <article class="project-single">
                <header class="project-header">
                    <h1 class="project-title"><?php the_title(); ?></h1>

                    <?php if ( ! empty( $categories ) && ! is_wp_error( $categories ) ) : ?>
                        <div class="project-categories">
                            <?php foreach ( $categories as $category ) : ?>
                                <span class="project-category-badge"><?php echo esc_html( $category->name ); ?></span>
                            <?php endforeach; ?>
                        </div>
                    <?php endif; ?>

                    <div class="project-info-row">
                        <?php if ( $cost ) : ?>
                            <div class="project-info-item">
                                <span class="project-info-label">Стоимость</span>
                                <span class="project-info-value"><?php echo esc_html( $cost ); ?> ₽</span>
                            </div>
                        <?php endif; ?>

                        <?php if ( $dev_time ) : ?>
                            <div class="project-info-item">
                                <span class="project-info-label">Время разработки</span>
                                <span class="project-info-value"><?php echo esc_html( $dev_time ); ?></span>
                            </div>
                        <?php endif; ?>
                    </div>
                </header>

                <?php if ( $image_url ) : ?>
                    <figure style="margin: 0 0 40px 0; text-align: center;">
                        <img src="<?php echo esc_url( $image_url ); ?>" alt="<?php echo esc_attr( $image_alt ?: get_the_title() ); ?>" style="max-width: 100%; height: auto; border-radius: 8px;">
                    </figure>
                <?php endif; ?>

                <div class="project-content">
                    <div class="project-main">
                        <div class="project-description">
                            <?php the_content(); ?>
                        </div>
                        <div class="project-description">
                            <?php echo $additional_details; ?>
                        </div>


                        <?php if ( ! empty( $gallery_ids ) ) : ?>
                            <section class="project-gallery">
                                <h2 class="project-gallery-title">Галерея проекта</h2>
                                <div class="project-gallery-grid">
                                    <?php
                                    $ids = explode( ',', $gallery_ids );
                                    foreach ( $ids as $id ) {
                                        $id = trim( $id );
                                        if ( ! empty( $id ) ) {
                                            $image_url = wp_get_attachment_image_url( $id, 'large' );
                                            $image_alt = get_post_meta( $id, '_wp_attachment_image_alt', true );
                                            if ( $image_url ) {
                                                echo '<div class="project-gallery-item"><img src="' . esc_url( $image_url ) . '" alt="' . esc_attr( $image_alt ) . '"></div>';
                                            }
                                        }
                                    }
                                    ?>
                                </div>
                            </section>
                        <?php endif; ?>
                    </div>

                    <aside class="project-sidebar">
                        <div class="project-details-box">
                            <h3 class="project-details-title">Детали проекта</h3>

                            <?php if ( $cost ) : ?>
                                <div class="project-details-item">
                                    <span class="project-details-label">Бюджет</span>
                                    <span class="project-details-value"><?php echo esc_html( $cost ); ?> ₽</span>
                                </div>
                            <?php endif; ?>

                            <?php if ( $dev_time ) : ?>
                                <div class="project-details-item">
                                    <span class="project-details-label">Длительность</span>
                                    <span class="project-details-value"><?php echo esc_html( $dev_time ); ?></span>
                                </div>
                            <?php endif; ?>

                            <?php if ( ! empty( $categories ) && ! is_wp_error( $categories ) ) : ?>
                                <div class="project-details-item">
                                    <span class="project-details-label">Категория</span>
                                    <span class="project-details-value">
                                        <?php
                                        $cat_names = wp_list_pluck( $categories, 'name' );
                                        echo esc_html( implode( ', ', $cat_names ) );
                                        ?>
                                    </span>
                                </div>
                            <?php endif; ?>

                            <?php
                            $published_date = get_the_date( 'd.m.Y' );
                            ?>
                            <div class="project-details-item">
                                <span class="project-details-label">Дата</span>
                                <span class="project-details-value"><?php echo esc_html( $published_date ); ?></span>
                            </div>
                        </div>
                    </aside>
                </div>
            </article>

            <?php
        }
    }
    ?>
</main>

<?php get_footer(); ?>
