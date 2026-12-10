<?php
get_header();

$search_query = get_search_query();
$found_posts = (int) $GLOBALS['wp_query']->found_posts;
?>

<section class="search-page container">
    <p class="search-page__eyebrow">
        <?= esc_html__('Search', 'fishka'); ?>
    </p>
    <h1 class="search-page__title title-xl">
        <?= esc_html__('Search results', 'fishka'); ?>
    </h1>

    <form class="search-page__form" action="<?= esc_url(home_url('/')); ?>" method="get" role="search">
        <label class="visually-hidden" for="search-page-input">
            <?= esc_html__('Search fishka', 'fishka'); ?>
        </label>
        <div class="search-page__field">
            <input class="search-page__input" id="search-page-input" type="search" name="s"
                   value="<?= esc_attr($search_query); ?>"
                   placeholder="<?= esc_attr__('Search fishka', 'fishka'); ?>">
            <button class="search-page__clear" type="button"
                    aria-label="<?= esc_attr__('Clear search', 'fishka'); ?>">
                <svg aria-hidden="true" width="14" height="14">
                    <use xlink:href="<?= esc_url(getSvgSpriteUrl()); ?>#close"/>
                </svg>
            </button>
            <button class="search-page__submit" type="submit"
                    aria-label="<?= esc_attr__('Search', 'fishka'); ?>">
                <svg aria-hidden="true" width="20" height="20">
                    <use xlink:href="<?= esc_url(getSvgSpriteUrl()); ?>#search"/>
                </svg>
            </button>
        </div>
    </form>

    <?php if ($search_query !== '') : ?>
        <p class="search-page__summary">
            <?php
            printf(
                esc_html(
                    _n(
                        '%1$s result for “%2$s”',
                        '%1$s results for “%2$s”',
                        $found_posts,
                        'fishka'
                    )
                ),
                number_format_i18n($found_posts),
                esc_html($search_query)
            );
            ?>
        </p>
    <?php endif; ?>

    <?php if (have_posts()) : ?>
        <ul class="search-page__list">
            <?php while (have_posts()) : the_post(); ?>
                <li class="search-page__item">
                    <?php get_template_part('templates/components/post-card', null, [
                        'post_id' => get_the_ID(),
                    ]); ?>
                </li>
            <?php endwhile; ?>
        </ul>

        <?php get_template_part('templates/partials/pagination', null, [
            'class_prefix' => 'search-page',
            'aria_label' => __('Search results pagination', 'fishka'),
        ]); ?>
    <?php else : ?>
        <p class="search-page__empty">
            <?= esc_html__('No results found.', 'fishka'); ?>
        </p>
    <?php endif; ?>
</section>

<?php
get_footer();
