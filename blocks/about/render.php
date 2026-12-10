<?php
require_once dirname(__DIR__) . '/_shared.php';

$eyebrow = fishka_block_attr($attributes, 'eyebrow', 'Про клуб');
$title = fishka_block_attr($attributes, 'title', 'Сюди приходять грати, знайомитися й пробувати нове');
$text = fishka_block_attr(
    $attributes,
    'text',
    'Локальний клуб у Луцьку. Тут сідають за стіл, знайомляться і проводять вечір інакше — з настілками, Magic і живою компанією.'
);
$note = fishka_block_attr(
    $attributes,
    'note',
    'Краще один раз сісти за стіл, ніж довго думати над цим.'
);
$photo_one = fishka_block_attr(
    $attributes,
    'photoOne',
    get_template_directory_uri() . '/img/home/about-cat.jpg'
);
$photo_one_alt = fishka_block_attr($attributes, 'photoOneAlt', 'Кіт біля столу з настільною грою');
$photo_two = fishka_block_attr(
    $attributes,
    'photoTwo',
    get_template_directory_uri() . '/img/home/about-table.jpg'
);
$photo_two_alt = fishka_block_attr($attributes, 'photoTwoAlt', 'Партія настільної гри за столом');

$tags = $attributes['tags'] ?? [
    ['title' => 'Ігротеки', 'text' => 'Відкритий стіл'],
    ['title' => 'Бібліотека ігор', 'text' => 'Підкажемо з чого почати'],
    ['title' => 'Спільнота', 'text' => 'Люди, до яких вертаються'],
];

$wrapper = fishka_block_wrapper_attributes($attributes, 'home-about', ['id' => 'about']);
?>
<section <?= $wrapper; ?>>
    <div class="container">
        <div class="home-about__top">
            <div class="home-about__intro">
                <p class="eyebrow"><?= esc_html($eyebrow); ?></p>
                <h2><?= esc_html($title); ?></h2>
                <p class="home-about__lead"><?= esc_html($text); ?></p>

                <ul class="home-about__tags">
                    <?php foreach ($tags as $index => $tag) : ?>
                        <li class="home-about__tag home-about__tag--<?= (int) $index + 1; ?>">
                            <strong><?= esc_html($tag['title']); ?></strong>
                            <span><?= esc_html($tag['text']); ?></span>
                        </li>
                    <?php endforeach; ?>
                </ul>
            </div>

            <div class="home-about__desk" role="group" aria-label="<?= esc_attr__('Атмосфера клубу', 'fishka'); ?>">
                <figure class="home-about__polaroid home-about__polaroid--one">
                    <div class="home-about__frame">
                        <img
                            src="<?= esc_url($photo_one); ?>"
                            alt="<?= esc_attr($photo_one_alt); ?>"
                            width="960"
                            height="720"
                            loading="lazy"
                            decoding="async"
                        >
                    </div>
                </figure>

                <figure class="home-about__polaroid home-about__polaroid--two">
                    <div class="home-about__frame">
                        <img
                            src="<?= esc_url($photo_two); ?>"
                            alt="<?= esc_attr($photo_two_alt); ?>"
                            width="960"
                            height="720"
                            loading="lazy"
                            decoding="async"
                        >
                    </div>
                </figure>

                <div class="home-about__note">
                    <p><?= esc_html($note); ?></p>
                </div>

                <span class="home-about__token" aria-hidden="true"></span>
                <span class="home-about__dice" aria-hidden="true">
                    <svg viewBox="0 0 40 40" fill="none" xmlns="http://www.w3.org/2000/svg">
                        <rect x="3.5" y="3.5" width="33" height="33" rx="4" stroke="currentColor" stroke-width="2.5"/>
                        <circle cx="12.5" cy="12.5" r="2.6" fill="currentColor"/>
                        <circle cx="27.5" cy="12.5" r="2.6" fill="currentColor"/>
                        <circle cx="20" cy="20" r="2.6" fill="currentColor"/>
                        <circle cx="12.5" cy="27.5" r="2.6" fill="currentColor"/>
                        <circle cx="27.5" cy="27.5" r="2.6" fill="currentColor"/>
                    </svg>
                </span>
            </div>
        </div>
    </div>
</section>
