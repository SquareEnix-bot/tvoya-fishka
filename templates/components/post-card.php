<?php

$post_id = !empty($args['post_id']) ? (int)$args['post_id'] : get_the_ID();

if (empty($post_id)) {
    return;
}

$base_class = 'post-card';
$extra_class = !empty($args['class_name']) ? $args['class_name'] : '';
$modifier = !empty($args['modifier']) ? sanitize_html_class($args['modifier']) : '';
$image_size = !empty($args['image_size']) ? $args['image_size'] : 'large';
$show_read_cta = !empty($args['show_read_cta']);

$class_names = [$base_class];

if (!empty($modifier)) {
    $class_names[] = $base_class . '--' . $modifier;
}

if (!empty($extra_class)) {
    $class_names[] = $extra_class;
}

$categories = get_the_category($post_id);
$permalink = get_permalink($post_id);
$title = get_the_title($post_id);
?>

<article class="<?= esc_attr(implode(' ', $class_names)); ?>">
    <a class="post-card__overlay-link"
       href="<?= esc_url($permalink); ?>"
       aria-label="<?= esc_attr(sprintf(__('Read article: %s', 'fishka'), $title)); ?>"></a>

    <div class="post-card__media">
        <?php $thumbnail_id = get_post_thumbnail_id($post_id); ?>

        <?= wp_get_attachment_image_with_fallback($thumbnail_id, $image_size, false,
                ['class' => 'img-cover']); ?>
    </div>

    <div class="post-card__body">
        <?php if (!empty($categories)) : ?>
            <ul class="post-card__tags" aria-label="<?= esc_attr__('Categories', 'fishka'); ?>">
                <?php foreach ($categories as $category) : ?>
                    <?php
                    $category_link = get_category_link($category);

                    if (is_wp_error($category_link)) {
                        continue;
                    }
                    ?>

                    <li class="post-card__tag-item">
                        <a class="post-card__tag" href="<?= esc_url($category_link); ?>">
                            <?= esc_html($category->name); ?>
                        </a>
                    </li>
                <?php endforeach; ?>
            </ul>
        <?php endif; ?>

        <h3 class="post-card__title title-m">
            <?= esc_html($title); ?>
        </h3>

        <div class="post-card__bottom">
            <div class="post-card__meta">
                <time class="post-card__date" datetime="<?= esc_attr(get_the_date('Y-m-d', $post_id)); ?>">
                    <?= esc_html(get_the_date('d/m/Y', $post_id)); ?>
                </time>
            </div>

            <?php if ($show_read_cta) : ?>
                <span class="post-card__cta" aria-hidden="true">
                    <span class="post-card__cta-label">
                        <?= esc_html__('Read more', 'fishka'); ?>
                    </span>

                    <svg class="post-card__cta-icon" aria-hidden="true" width="21" height="18">
                        <use xlink:href="<?= esc_url(getSvgSpriteUrl()); ?>#arrow-more"/>
                    </svg>
                </span>
            <?php else : ?>
                <span class="post-card__arrow" aria-hidden="true">
                    <svg class="post-card__arrow-icon" aria-hidden="true" width="21" height="18">
                        <use xlink:href="<?= esc_url(getSvgSpriteUrl()); ?>#arrow-more"/>
                    </svg>
                </span>
            <?php endif; ?>
        </div>
    </div>
</article>
