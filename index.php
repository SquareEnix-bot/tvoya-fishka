<?php
get_header();

if (is_singular()) { ?>
    <section class="singular container">
        <div class="singular-content">
            <h1 class="singular-content__title title-xl">
                <?= get_the_title(); ?>
            </h1>
            <?php the_content(); ?>
        </div>
    </section>
<?php } else {
    $page_title = '';

    if (is_category()) {
        $category = get_queried_object();
        $page_title = esc_html($category->name);
    } elseif (is_post_type_archive()) {
        $post_type = get_post_type_object(get_post_type());
        if ($post_type) {
            $page_title = esc_html($post_type->labels->name);
        }
    } else {
        $page_title = esc_html__('Archive', 'fishka');
    }

    if (have_posts()) { ?>
        <section class="blog-body container">
            <h1 class="blog-body__title"><?= $page_title ?></h1>
            <ul class="blog-body__list">
                <?php while (have_posts()) {
                    the_post(); ?>
                    <li class="blog-body__item">
                        <?php get_template_part('templates/components/post-card', null, [
                            'post_id' => get_the_ID(),
                            'show_read_cta' => true,
                        ]); ?>
                    </li>
                <?php } ?>
            </ul>
            <div class="blog-body__pagination">
                <?php get_template_part('templates/partials/pagination', null, [
                    'class_prefix' => 'blog-body',
                ]); ?>
            </div>
        </section>
    <?php }
}

get_footer();
