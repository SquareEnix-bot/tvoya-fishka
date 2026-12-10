<?php

/**
 * Returns a WordPress attachment image by ID.
 * If the attachment ID is empty or invalid, returns a fallback image from the theme files.
 *
 * @param int|string $attachment_id Attachment ID or post ID with featured image.
 * @param string|int[] $size Image size. Default 'full'.
 * @param bool $icon Whether the image should be treated as an icon. Default false.
 * @param array $attr Image attributes. Default empty array.
 * @param string $fallback_path Relative path to fallback image inside the theme.
 *
 * @return string Image HTML markup.
 */
function wp_get_attachment_image_with_fallback($attachment_id, $size = 'full', $icon = false, $attr = [], $fallback_path = '/img/general-img.png')
{
    if ($attachment_id && get_post_type($attachment_id) && has_post_thumbnail($attachment_id)) {
        $attachment_id = get_post_thumbnail_id($attachment_id);
    }

    if (!empty($attachment_id) && wp_get_attachment_image_src($attachment_id, $size, $icon)) {
        return wp_get_attachment_image($attachment_id, $size, $icon, $attr);
    }

    $fallback_url = get_template_directory_uri() . $fallback_path;
    $fallback_file = get_template_directory() . $fallback_path;

    $width = '';
    $height = '';

    if (is_file($fallback_file)) {
        $fallback_size = getimagesize($fallback_file);

        if (!empty($fallback_size[0]) && !empty($fallback_size[1])) {
            $width = ' width="' . esc_attr($fallback_size[0]) . '"';
            $height = ' height="' . esc_attr($fallback_size[1]) . '"';
        }
    }

    $class = !empty($attr['class']) ? ' class="' . esc_attr($attr['class']) . '"' : '';
    $alt = isset($attr['alt']) ? $attr['alt'] : '';

    return '<img src="' . esc_url($fallback_url) . '"' . $width . $height . ' alt="' . esc_attr($alt) . '"' . $class . ' loading="lazy" decoding="async">';
}


/**
 * Builds a lazy-loaded <img> tag from an image ID or post ID with optional fallback.
 *
 * @param int $imgId Attachment ID or post ID with featured image.
 * @param string $imgSize Registered image size.
 * @param string $classes Additional CSS classes.
 * @param bool $useDefault Whether to use default image if no image found. Default true.
 *
 * @return string HTML <img> tag with lazysizes.
 */
function wp_get_attachment_image_lazy($imgId, $imgSize = 'full', $classes = '', $useDefault = false)
{
    if ($imgId && get_post_type($imgId) && has_post_thumbnail($imgId)) {
        $imgId = get_post_thumbnail_id($imgId);
    }

    $default_image_url = get_template_directory_uri() . '/img/general-img.png';

    if (empty($imgId) || !wp_get_attachment_image_src($imgId, $imgSize)) {
        if ($useDefault) {
            return '<img src="' . esc_url($default_image_url) . '" alt="Default image" class="lazyload ' . esc_attr($classes) . '" />';
        }
        return '';
    }

    $img_data = wp_get_attachment_image_src($imgId, $imgSize);
    [$src, $w_val, $h_val] = $img_data;

    $w = 'width="' . esc_attr($w_val) . '"';
    $h = 'height="' . esc_attr($h_val) . '"';

    $srcSet = wp_get_attachment_image_srcset($imgId, $imgSize);
    $sizes = wp_get_attachment_image_sizes($imgId, $imgSize);

    $alt = get_post_meta($imgId, '_wp_attachment_image_alt', true);
    if (empty($alt)) {
        $alt = explode('.', basename(get_attached_file($imgId)))[0];
    }

    $classes .= ' lazyload';

    $html = <<<HTML
<img 
  src="data:image/gif;base64,R0lGODlhAQABAAD/ACwAAAAAAQABAAACADs=" 
  {$w} 
  {$h} 
  data-src="{$src}" 
  data-srcset="{$srcSet}" 
  data-sizes="{$sizes}" 
  alt="{$alt}" 
  class="{$classes}">
HTML;

    return $html;
}


/**
 * Convert file contents to base64
 *
 * @param $filename
 * @param string $filetype
 *
 * @return string
 */
function base64_encode_image($filename, $filetype = 'png')
{
    if ($filename) {
        $imgbinary = file_get_contents($filename);

        return 'data:image/' . $filetype . ';base64,' . base64_encode($imgbinary);
    }

    return 'No image';
}


function getSvgSpriteUrl()
{
    return get_template_directory_uri() . "/img/svg-sprite.svg?" . getVer('/img/svg-sprite.svg');
}


/**
 * Gets svg icon content by ID
 * Useful for SVG from admin that needs to change a color
 *
 * @param int $svgId
 *
 * @return string SVG file contents
 */
function getSvgContentsById($svgId)
{
    $svgPath = get_attached_file($svgId);

    if (file_exists($svgPath)) {
        return str_replace(
            '<?xml version="1.0" encoding="UTF-8"?>',
            '',
            file_get_contents($svgPath)
        );
    }

    return '';
}


/**
 * Gets inline SVG content by attachment ID.
 *
 * @param int $attachment_id SVG attachment ID.
 *
 * @return string SVG file contents.
 */
function fishka_get_svg_contents_by_id(int $attachment_id): string
{
    if (empty($attachment_id)) {
        return '';
    }

    $file_path = get_attached_file($attachment_id);

    if (empty($file_path) || !file_exists($file_path)) {
        return '';
    }

    if (pathinfo($file_path, PATHINFO_EXTENSION) !== 'svg') {
        return '';
    }

    $contents = file_get_contents($file_path);

    if (empty($contents)) {
        return '';
    }

    return str_replace(
        [
            '<?xml version="1.0" encoding="UTF-8"?>',
            '<?xml version="1.0" encoding="utf-8"?>',
        ],
        '',
        $contents
    );
}


/**
 * Gets SVG file contents from the theme SVG dist folder.
 *
 * @param string $filename SVG filename from img/svg/dist.
 *
 * @return string SVG file contents without XML header.
 */
function fishka_get_theme_svg_dist_contents($filename): string
{
    if (empty($filename)) {
        return '';
    }

    $filename = basename($filename);

    if (strtolower(pathinfo($filename, PATHINFO_EXTENSION)) !== 'svg') {
        return '';
    }

    $file_path = wp_normalize_path(get_template_directory() . '/img/svg/dist/' . $filename);

    if (!file_exists($file_path) || !is_readable($file_path)) {
        return '';
    }

    $contents = file_get_contents($file_path);

    if (empty($contents)) {
        return '';
    }

    return str_replace(
        '<?xml version="1.0" encoding="UTF-8"?>',
        '',
        $contents
    );
}


/**
 * Gets custom logo from Appearance menu.
 *
 * @param string $class
 *
 * @return mixed|string
 */
function getLogo($class = "header-logo")
{
    $logo = get_custom_logo();
    if (is_front_page() || !is_home()) {
        $logo = str_replace('<a', '<div', $logo);
        $logo = str_replace('</a>', '</div>', $logo);
    }
    $logo = str_replace('custom-logo-link', $class, $logo);
    $logo = str_replace('custom-logo', $class . '__img', $logo);
    $logo = str_replace('itemprop="url"', '', $logo);
    $logo = str_replace('itemprop="logo"', '', $logo);

    return $logo;
}


/**
 * Renders a link array as an anchor.
 *
 * @param mixed $link Link array with url/title/target keys.
 * @param string $class CSS classes for the rendered element.
 * @param string $before_html HTML inserted before the link title.
 * @param string $after_html HTML inserted after the link title.
 * @param bool $show_title Whether to show the link title.
 *
 * @return string Rendered link HTML, or an empty string if the link is empty.
 */
function fishka_render_link(
    mixed $link,
    string $class = '',
    string $before_html = '',
    string $after_html = '',
    bool $show_title = true
): string {
    if (!is_array($link) || empty($link['url']) || empty($link['title'])) {
        return '';
    }

    $target = !empty($link['target']) ? $link['target'] : '_self';

    $allowed_title_tags = [
        'strong' => [],
    ];

    $title = wp_kses($link['title'], $allowed_title_tags);
    $aria_label = wp_strip_all_tags($link['title']);

    $content = $before_html;

    if ($show_title) {
        $content .= '<span>' . $title . '</span>';
    }

    $content .= $after_html;

    $target_attr = $target !== '_self' ? ' target="' . esc_attr($target) . '" rel="noopener noreferrer"' : '';

    return sprintf(
        '<a href="%s" class="%s" aria-label="%s"%s>%s</a>',
        esc_url($link['url']),
        esc_attr($class),
        esc_attr($aria_label),
        $target_attr,
        $content
    );
}
