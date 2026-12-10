<?php
get_header();

$term = get_queried_object();
$page_title = $term instanceof WP_Term ? esc_html($term->name) : esc_html__('Archive', 'fishka');
?>

<section class="blog-body container">
    <h1 class="blog-body__title"><?= $page_title; ?></h1>

    <?php if (have_posts()) : ?>
        <ul class="blog-body__list">
            <?php while (have_posts()) : the_post(); ?>
                <li class="blog-body__item">
                    <?php get_template_part('templates/components/post-card', null, [
                        'post_id' => get_the_ID(),
                        'show_read_cta' => true,
                    ]); ?>
                </li>
            <?php endwhile; ?>
        </ul>

        <div class="blog-body__pagination">
            <?php get_template_part('templates/partials/pagination', null, [
                'class_prefix' => 'blog-body',
            ]); ?>
        </div>
    <?php else : ?>
        <p><?= esc_html__('No posts found.', 'fishka'); ?></p>
    <?php endif; ?>
</section>

<?php
get_footer();
