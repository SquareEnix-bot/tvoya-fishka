<?php
// Theme setup and frontend-related tweaks

/**
 * Club front UI (including /events-management/) is Ukrainian even when
 * WP site/admin locale is en_US. Classic wp-admin and WP-CLI keep site locale.
 */
function fishka_force_front_uk_locale(string $locale): string
{
    if (is_admin()) {
        return $locale;
    }

    if (defined('WP_CLI') && WP_CLI) {
        return $locale;
    }

    return 'uk';
}
add_filter('locale', 'fishka_force_front_uk_locale', 1);
add_filter('determine_locale', 'fishka_force_front_uk_locale', 1);

function theme_setup()
{
    load_theme_textdomain('fishka', get_template_directory() . '/languages');

    add_theme_support('post-thumbnails');
    add_theme_support('title-tag');
    // add_theme_support('custom-logo');

    // add_image_size('small', 300, 300, true);
}
add_action('after_setup_theme', 'theme_setup');

// Auto-fill image attributes from attachment
function isa_add_img_title($attr, $attachment = null)
{
    if (!empty($attr['alt'])) {
        $attr['title'] = $attr['alt'];
        return $attr;
    }

    $img_title   = trim(strip_tags($attachment->post_title));
    $attr['alt'] = $img_title;

    return $attr;
}
add_filter('wp_get_attachment_image_attributes', 'isa_add_img_title', 10, 2);

// Allow SVG upload
function theme_allow_svg_upload($mimes)
{
    $mimes['svg'] = 'image/svg+xml';
    return $mimes;
}
add_filter('upload_mimes', 'theme_allow_svg_upload');

// Fix SVG sizes on frontend
function theme_fix_svg_size_attributes($out, $id)
{
    $image_url = wp_get_attachment_url($id);
    $file_ext  = pathinfo($image_url, PATHINFO_EXTENSION);

    if (is_admin() || $file_ext !== 'svg') {
        return false;
    }

    return array($image_url, null, null, false);
}
add_filter('image_downsize', 'theme_fix_svg_size_attributes', 10, 2);

// Main query tweaks + category filter via ?categories[]=slug
function theme_modify_main_query($query)
{
    if (!is_admin() && $query->is_main_query()) {
        if (isset($_GET['categories']) && !empty($_GET['categories'])) {
            $categories = array_map('sanitize_text_field', (array) $_GET['categories']);

            $tax_query = array(
                array(
                    'taxonomy' => 'category',
                    'field'    => 'slug',
                    'terms'    => $categories,
                    'operator' => 'IN',
                ),
            );

            $query->set('tax_query', $tax_query);
        }

        // Example: set posts per page if needed
        // $query->set('posts_per_page', 9);
    }
}
add_action('pre_get_posts', 'theme_modify_main_query');

// Optional: excerpt settings
function theme_excerpt_more($more)
{
    return '...';
}
// add_filter('excerpt_more', 'theme_excerpt_more');

function theme_excerpt_length($length)
{
    return 20;
}
// add_filter('excerpt_length', 'theme_excerpt_length');

// Optional: add light/dark body class based on context
function theme_add_custom_body_class($classes)
{
    if (
        is_singular(array('service', 'artwork', 'post')) ||
        is_post_type_archive('artwork') ||
        is_home()
    ) {
        $classes[] = 'light';
    } else {
        $classes[] = 'dark';
    }

    return $classes;
}
// add_filter('body_class', 'theme_add_custom_body_class');

add_filter('tiny_mce_before_init', function ($init) {
    $custom_colors = [
        'FFFFFF', 'White',
        'F4F0E8', 'Background',
        '171717', 'Text',
        '6D685F', 'Muted',
        'D92924', 'Red',
        'B91F1B', 'Red Dark',
        '151412', 'Dark BG',
        'F3EEE5', 'Dark Text',
    ];

    $init['textcolor_map'] = wp_json_encode($custom_colors);
    $init['textcolor_rows'] = 2;

    return $init;
});