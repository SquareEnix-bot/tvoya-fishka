<!doctype html>
<html <?php language_attributes(); ?>>
<head>
    <meta charset="<?php bloginfo('charset'); ?>">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <script>
        (function () {
            try {
                var key = 'fishka-theme';
                var stored = localStorage.getItem(key);
                document.documentElement.setAttribute('data-theme', stored === 'dark' ? 'dark' : 'light');
            } catch (e) {
                document.documentElement.setAttribute('data-theme', 'light');
            }
        })();
    </script>
    <?php wp_head(); ?>
    <style>
        <?php include get_template_directory() . '/custom-styles.css'; ?>
    </style>
</head>

<body <?php body_class(); ?>>
<?php wp_body_open(); ?>

<header class="site-header">
    <div class="container">
        <div class="site-header__panel site-header__inner">
            <a class="site-header__logo" href="<?= esc_url(home_url('/')); ?>"
               aria-label="<?= esc_attr(get_bloginfo('name') ?: 'Твоя фішка'); ?>">
                <?php if (has_custom_logo()) : ?>
                    <?php the_custom_logo(); ?>
                <?php else : ?>
                    <?php
                    $logo_light = get_template_directory_uri() . '/img/logo/logo-for-light.png';
                    $logo_dark = get_template_directory_uri() . '/img/logo/logo-for-dark.png';
                    $logo_alt = get_bloginfo('name') ?: 'Твоя фішка';
                    ?>
                    <img
                        class="site-header__logo-img site-header__logo-img--for-light"
                        src="<?= esc_url($logo_light); ?>"
                        alt=""
                        width="220"
                        height="90"
                        decoding="async"
                    >
                    <img
                        class="site-header__logo-img site-header__logo-img--for-dark"
                        src="<?= esc_url($logo_dark); ?>"
                        alt=""
                        width="220"
                        height="90"
                        decoding="async"
                    >
                <?php endif; ?>
            </a>

            <button
                class="site-header__menu-toggle"
                type="button"
                data-menu-toggle
                aria-controls="primary-navigation"
                aria-expanded="false"
                aria-label="<?= esc_attr__('Відкрити меню', 'fishka'); ?>"
            >
                <svg class="site-header__menu-toggle-icon" viewBox="0 0 40 40" fill="none" xmlns="http://www.w3.org/2000/svg" aria-hidden="true" focusable="false">
                    <rect x="3.5" y="3.5" width="33" height="33" rx="4" stroke="currentColor" stroke-width="2.5"/>
                    <circle cx="12.5" cy="12.5" r="2.6" fill="currentColor"/>
                    <circle cx="27.5" cy="12.5" r="2.6" fill="currentColor"/>
                    <circle cx="20" cy="20" r="2.6" fill="currentColor"/>
                    <circle cx="12.5" cy="27.5" r="2.6" fill="currentColor"/>
                    <circle cx="27.5" cy="27.5" r="2.6" fill="currentColor"/>
                </svg>
            </button>

            <div class="site-header__navigation" id="primary-navigation" data-menu>
                <nav class="site-header__nav" aria-label="<?= esc_attr__('Головна навігація', 'fishka'); ?>">
                    <?php if (has_nav_menu('header_main')) : ?>
                        <?php
                        wp_nav_menu([
                            'theme_location' => 'header_main',
                            'container' => false,
                            'menu_class' => 'site-header__menu',
                            'fallback_cb' => false,
                            'depth' => 1,
                        ]);
                        ?>
                    <?php else : ?>
                        <ul class="site-header__menu">
                            <li><a href="<?= esc_url(home_url('/#schedule')); ?>"><?= esc_html__('Розклад', 'fishka'); ?></a></li>
                            <li><a href="<?= esc_url(home_url('/#about')); ?>"><?= esc_html__('Про нас', 'fishka'); ?></a></li>
                            <li><a href="<?= esc_url(home_url('/#contacts')); ?>"><?= esc_html__('Контакти', 'fishka'); ?></a></li>
                        </ul>
                    <?php endif; ?>
                </nav>

                <div class="site-header__actions">
                    <button
                        class="theme-switch"
                        type="button"
                        data-theme-toggle
                        role="switch"
                        aria-checked="false"
                        aria-label="<?= esc_attr__('Увімкнути темну тему', 'fishka'); ?>"
                    >
                        <span class="theme-switch__track" aria-hidden="true">
                            <span class="theme-switch__thumb">
                                <svg class="theme-switch__icon theme-switch__icon--sun" viewBox="0 0 16 16" fill="none" xmlns="http://www.w3.org/2000/svg">
                                    <circle cx="8" cy="8" r="2.25" stroke="currentColor" stroke-width="1.4"/>
                                    <path d="M8 1.5v1.6M8 12.9v1.6M1.5 8h1.6M12.9 8h1.6M3.4 3.4l1.1 1.1M11.5 11.5l1.1 1.1M12.6 3.4l-1.1 1.1M4.5 11.5l-1.1 1.1" stroke="currentColor" stroke-width="1.4" stroke-linecap="round"/>
                                </svg>
                                <svg class="theme-switch__icon theme-switch__icon--moon" viewBox="0 0 16 16" fill="none" xmlns="http://www.w3.org/2000/svg">
                                    <path d="M12.6 9.2A4.75 4.75 0 0 1 6.8 3.4 4.9 4.9 0 1 0 12.6 9.2Z" stroke="currentColor" stroke-width="1.4" stroke-linejoin="round"/>
                                </svg>
                            </span>
                        </span>
                    </button>

                    <a class="button button--primary site-header__cta" href="<?= esc_url(home_url('/#schedule')); ?>">
                        <?= esc_html__('Дивитися розклад', 'fishka'); ?>
                    </a>
                </div>
            </div>
        </div>
    </div>
</header>

<main class="main-content">
