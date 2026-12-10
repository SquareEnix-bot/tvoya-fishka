<?php

// Include front styles
add_action('wp_enqueue_scripts', 'fishka_enqueue_styles');

function fishka_enqueue_styles()
{
    wp_enqueue_style(
        'fishka-fonts',
        'https://fonts.googleapis.com/css2?family=Golos+Text:wght@400;500;600;700&family=Unbounded:wght@400;500;600;700&display=swap',
        [],
        null
    );

    wp_enqueue_style(
        'fishka-styles',
        get_template_directory_uri() . '/css/styles.min.css',
        ['fishka-fonts'],
        getVer('/css/styles.min.css')
    );
}

add_action('wp_head', 'fishka_font_preconnect', 1);

function fishka_font_preconnect()
{
    echo '<link rel="preconnect" href="https://fonts.googleapis.com">' . "\n";
    echo '<link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>' . "\n";
}

// Include editor styles (theme design system for block previews)
add_action('after_setup_theme', 'fishka_add_editor_styles');

function fishka_add_editor_styles()
{
    add_theme_support('editor-styles');
    add_editor_style(
        'https://fonts.googleapis.com/css2?family=Golos+Text:wght@400;500;600;700&family=Unbounded:wght@400;500;600;700&display=swap'
    );
    add_editor_style('css/styles.min.css');
    add_editor_style('css/editor.min.css');
}

// Register reusable theme assets
add_action('init', 'fishka_register_theme_assets');

function fishka_register_theme_assets()
{
    wp_register_script(
        'fishka-theme-switcher',
        get_template_directory_uri() . '/js/components/theme-switcher.js',
        [],
        getVer('/js/components/theme-switcher.js'),
        true
    );

    wp_register_script(
        'fishka-navigation',
        get_template_directory_uri() . '/js/components/navigation.js',
        [],
        getVer('/js/components/navigation.js'),
        true
    );

    wp_register_script(
        'fishka-schedule',
        get_template_directory_uri() . '/js/components/schedule.js',
        [],
        getVer('/js/components/schedule.js'),
        true
    );
}

// Include global scripts
add_action('wp_enqueue_scripts', 'fishka_enqueue_scripts');

function fishka_enqueue_scripts()
{
    wp_enqueue_script('fishka-theme-switcher');
    wp_enqueue_script('fishka-navigation');
    wp_enqueue_script('fishka-schedule');
}

// Disable Gutenberg front styles (theme owns typography/layout)
add_action('wp_enqueue_scripts', function () {
    wp_dequeue_style('wp-block-library');
}, 100);

// Add defer to JS scripts on the front
add_filter('script_loader_tag', function ($tag, $handle) {
    $exclude_handles = [
        'jquery',
        'recaptcha',
        'wp-i18n',
        'wp-polyfill',
        'wp-hooks',
        'wp-element',
    ];

    if (!is_admin() && !in_array($handle, $exclude_handles, true)) {
        return str_replace(' src', ' defer src', $tag);
    }

    return $tag;
}, 10, 2);
