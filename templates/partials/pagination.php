<?php

$class_prefix = !empty($args['class_prefix']) ? sanitize_html_class($args['class_prefix']) : 'blog-body';
$aria_label = !empty($args['aria_label']) ? $args['aria_label'] : __('Posts pagination', 'fishka');

$pagination = paginate_links([
    'type' => 'array',
    'prev_text' => '<svg class="' . esc_attr($class_prefix) . '__pagination-icon" aria-hidden="true" width="8" height="15"><use xlink:href="' . esc_url(getSvgSpriteUrl()) . '#chevron-prev"/></svg>',
    'next_text' => '<svg class="' . esc_attr($class_prefix) . '__pagination-icon" aria-hidden="true" width="8" height="15"><use xlink:href="' . esc_url(getSvgSpriteUrl()) . '#chevron-prev"/></svg>',
]);

if (empty($pagination)) {
    return;
}
?>

<nav class="<?= esc_attr($class_prefix); ?>__pagination" aria-label="<?= esc_attr($aria_label); ?>">
    <ul class="<?= esc_attr($class_prefix); ?>__pagination-list">
        <?php foreach ($pagination as $pagination_link) : ?>
            <li class="<?= esc_attr($class_prefix); ?>__pagination-item">
                <?= $pagination_link; ?>
            </li>
        <?php endforeach; ?>
    </ul>
</nav>
