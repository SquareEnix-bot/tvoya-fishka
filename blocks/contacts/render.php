<?php
require_once dirname(__DIR__) . '/_shared.php';
require_once dirname(__DIR__) . '/schedule/data.php';

$schedule = fishka_get_schedule_prototype();

$eyebrow = fishka_block_attr($attributes, 'eyebrow', 'Де ми');
$title = fishka_block_attr($attributes, 'title', 'Заходь у');
$title_accent = fishka_block_attr($attributes, 'titleAccent', '«Твою фішку»');
$address_label = fishka_block_attr($attributes, 'addressLabel', 'Адреса');
$address_value = fishka_block_attr(
    $attributes,
    'addressValue',
    'м. Луцьк, вул. Лесі Українки 33а, офісний центр «Старе місто», 4 поверх'
);
$hours_label = fishka_block_attr($attributes, 'hoursLabel', 'Години');
$hours_value = fishka_block_attr($attributes, 'hoursValue', $schedule['standing_hours']);
// Migrate stale vague copy still saved on older block instances.
if ($hours_value === '' || $hours_value === 'За актуальним розкладом') {
    $hours_value = $schedule['standing_hours'];
}
$hours_schedule_label = fishka_block_attr($attributes, 'hoursScheduleLabel', 'Див. розклад');
$contact_label = fishka_block_attr($attributes, 'contactLabel', 'Зв’язок');
$telegram_label = fishka_block_attr($attributes, 'telegramLabel', 'Telegram');
$telegram_url = fishka_block_attr($attributes, 'telegramUrl', 'https://t.me/+HVfLXv3mJU02OTI6');
$instagram_label = fishka_block_attr($attributes, 'instagramLabel', 'Instagram');
$instagram_url = fishka_block_attr($attributes, 'instagramUrl', 'https://www.instagram.com/tvoya_fishka_lutsk/');
$cta_label = fishka_block_attr($attributes, 'ctaLabel', 'Побудувати маршрут');
$cta_url = fishka_block_attr($attributes, 'ctaUrl', 'https://share.google/cim0yY2YkoA6qDYMX');
$map_embed_url = fishka_block_attr(
    $attributes,
    'mapEmbedUrl',
    'https://maps.google.com/maps?q=50.743509,25.320889&hl=uk&z=17&output=embed'
);
$map_title = fishka_block_attr($attributes, 'mapTitle', 'Карта: Твоя фішка, Луцьк');

$wrapper = fishka_block_wrapper_attributes($attributes, 'home-contacts', ['id' => 'contacts']);
$schedule_url = home_url('/#schedule');
?>
<section <?= $wrapper; ?>>
    <div class="container home-contacts__grid">
        <div class="home-contacts__content">
            <p class="eyebrow"><?= esc_html($eyebrow); ?></p>
            <h2 class="home-contacts__title">
                <?= esc_html($title); ?>
                <span class="accent home-contacts__brand"><?= esc_html($title_accent); ?></span>
            </h2>

            <ul class="home-contacts__details">
                <li class="home-contacts__card home-contacts__card--1">
                    <span><?= esc_html($address_label); ?></span>
                    <strong><?= esc_html($address_value); ?></strong>
                </li>
                <li class="home-contacts__card home-contacts__card--2">
                    <span><?= esc_html($hours_label); ?></span>
                    <strong><?= esc_html($hours_value); ?></strong>
                    <a class="home-contacts__hours-link" href="<?= esc_url($schedule_url); ?>"><?= esc_html($hours_schedule_label); ?></a>
                </li>
                <li class="home-contacts__card home-contacts__card--3">
                    <span><?= esc_html($contact_label); ?></span>
                    <div class="home-contacts__socials">
                        <a href="<?= esc_url($telegram_url); ?>" target="_blank" rel="noopener noreferrer"><?= esc_html($telegram_label); ?></a>
                        <span aria-hidden="true">·</span>
                        <a href="<?= esc_url($instagram_url); ?>" target="_blank" rel="noopener noreferrer"><?= esc_html($instagram_label); ?></a>
                    </div>
                </li>
            </ul>

            <a
                class="button button--primary home-contacts__cta"
                href="<?= esc_url($cta_url); ?>"
                target="_blank"
                rel="noopener noreferrer"
            ><?= esc_html($cta_label); ?></a>
        </div>

        <div class="home-contacts__map-wrap">
            <div class="home-contacts__map">
                <iframe
                    title="<?= esc_attr($map_title); ?>"
                    src="<?= esc_url($map_embed_url); ?>"
                    loading="lazy"
                    referrerpolicy="no-referrer-when-downgrade"
                    allowfullscreen
                ></iframe>
            </div>
            <span class="home-contacts__pin" aria-hidden="true"></span>
        </div>
    </div>
</section>
