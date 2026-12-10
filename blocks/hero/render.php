<?php
/**
 * @var array    $attributes
 * @var string   $content
 * @var WP_Block $block
 */

require_once dirname(__DIR__) . '/_shared.php';
require_once dirname(__DIR__) . '/schedule/data.php';

$title = fishka_block_attr($attributes, 'title', 'Тут знаходять свою');
$title_accent = fishka_block_attr($attributes, 'titleAccent', 'фішку.');
$text = fishka_block_attr(
    $attributes,
    'text',
    'Приходь сам або з компанією — підберемо гру й пояснимо правила. Ігротеки, Magic і нові знайомства — навіть якщо ти тут уперше.'
);
$primary_label = fishka_block_attr($attributes, 'primaryLabel', 'Дивитися розклад');
$primary_url = fishka_block_attr($attributes, 'primaryUrl', '#schedule');
$secondary_label = fishka_block_attr($attributes, 'secondaryLabel', 'Як нас знайти?');
$secondary_url = fishka_block_attr($attributes, 'secondaryUrl', '#contacts');
$brand_label = fishka_block_attr($attributes, 'brandLabel', 'Твоя фішка');
$visual_label = fishka_block_attr($attributes, 'visualLabel', 'Партія за столом у клубі');
$default_visual = get_template_directory_uri() . '/img/home/about-table.jpg';
$visual_image = fishka_block_attr($attributes, 'visualImage', $default_visual);
// Prefer club-table art direction over the older shelf stock still saved on some instances.
if (
    $visual_image === ''
    || str_contains($visual_image, 'hero-games.jpg')
) {
    $visual_image = $default_visual;
}
if ($visual_label === 'Фото клубу') {
    $visual_label = 'Партія за столом у клубі';
}

// Always derive next-event from the shared schedule prototype (never drift from #schedule).
$next_event = fishka_get_next_event_card();
$next_event_label = $next_event['label'];
$next_event_day = $next_event['day'];
$next_event_month = $next_event['month'];
$next_event_time = $next_event['time'];
$next_event_title = $next_event['title'];

$wrapper = fishka_block_wrapper_attributes($attributes, 'home-hero');
?>
<section <?= $wrapper; ?>>
    <div class="container home-hero__grid">
        <div class="home-hero__content">
            <p class="home-hero__brand"><?= esc_html($brand_label); ?></p>
            <h1>
                <?= esc_html($title); ?>
                <span class="accent"><?= esc_html($title_accent); ?></span>
            </h1>
            <p class="home-hero__text"><?= esc_html($text); ?></p>
            <div class="home-hero__actions">
                <a class="button button--primary" href="<?= esc_url($primary_url); ?>"><?= esc_html($primary_label); ?></a>
                <a class="button button--secondary" href="<?= esc_url($secondary_url); ?>"><?= esc_html($secondary_label); ?></a>
            </div>
        </div>

        <div class="home-hero__visual">
            <figure class="home-hero__media">
                <img
                    src="<?= esc_url($visual_image); ?>"
                    alt="<?= esc_attr($visual_label); ?>"
                    width="960"
                    height="768"
                    decoding="async"
                    fetchpriority="high"
                >
            </figure>

            <aside class="home-hero__next-event" aria-label="<?= esc_attr($next_event_label); ?>">
                <span class="home-hero__next-event-label"><?= esc_html($next_event_label); ?></span>
                <div class="home-hero__next-event-main">
                    <span class="home-hero__next-event-day"><?= esc_html($next_event_day); ?></span>
                    <div class="home-hero__next-event-meta">
                        <span class="home-hero__next-event-month"><?= esc_html($next_event_month); ?></span>
                        <span class="home-hero__next-event-time"><?= esc_html($next_event_time); ?></span>
                    </div>
                </div>
                <strong class="home-hero__next-event-title"><?= esc_html($next_event_title); ?></strong>
            </aside>

            <span class="home-hero__dice" aria-hidden="true">
                <svg viewBox="0 0 40 40" fill="none" xmlns="http://www.w3.org/2000/svg">
                    <rect x="3.5" y="3.5" width="33" height="33" rx="4" stroke="currentColor" stroke-width="2.5"/>
                    <circle cx="12.5" cy="12.5" r="2.6" fill="currentColor"/>
                    <circle cx="27.5" cy="12.5" r="2.6" fill="currentColor"/>
                    <circle cx="20" cy="20" r="2.6" fill="currentColor"/>
                    <circle cx="12.5" cy="27.5" r="2.6" fill="currentColor"/>
                    <circle cx="27.5" cy="27.5" r="2.6" fill="currentColor"/>
                </svg>
            </span>

            <span class="home-hero__chip" aria-hidden="true"></span>
        </div>
    </div>
</section>
