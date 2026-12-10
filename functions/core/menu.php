<?php

add_action('after_setup_theme', 'fishka_register_theme_menus');

function fishka_register_theme_menus(): void
{
    register_nav_menus([
        'header_top' => __('Header - Top Menu', 'fishka'),
        'header_main' => __('Header - Main Menu', 'fishka'),
        'footer_main' => __('Footer - Main Navigation', 'fishka'),
        'footer_legal' => __('Footer - Legal links', 'fishka'),
    ]);
}

// This filter modifies the `wp_nav_menu_args` to set a custom HTML structure for menus.
add_filter('wp_nav_menu_args', function ($args) {
    if (!empty($args['theme_location']) && $args['theme_location'] === 'footer_main') {
        $args['items_wrap'] = '%3$s';

        return $args;
    }

    $args['items_wrap'] = '<ul class="%2$s">%3$s</ul>';

    return $args;
});

// This filter removes the `id` attribute from all `<li>` elements in navigation menus.
add_filter('nav_menu_item_id', function () {
    return '';
}, 10);

// This filter modifies the CSS classes for <li> elements in WordPress menus.
add_filter('nav_menu_css_class', function ($classes, $item, $args, $depth) {
    if (!empty($args->theme_location) && $args->theme_location === 'footer_legal') {
        return ['main-footer__legal-item'];
    }

    $menuClass = !empty($args->menu_class) ? getBEMBlockName($args->menu_class) : 'menu';

    if ($depth > 0) {
        return ['sub-menu__item'];
    }

    $classes[] = $menuClass . '__item';

    if (in_array('menu-item-has-children', $classes, true)) {
        $classes[] = $menuClass . '__item--parent';
    }

    if (in_array('current-menu-item', $classes, true)) {
        $classes[] = $menuClass . '__item--current';
    }

    foreach ($classes as $key => $class) {
        if (
            stripos($class, 'menu-item') !== false ||
            stripos($class, 'page-item') !== false ||
            stripos($class, 'page_item') !== false
        ) {
            unset($classes[$key]);
        }
    }

    return $classes;
}, 10, 4);

// This filter modifies the `class` attribute for <a> elements in WordPress menus.
add_filter('nav_menu_link_attributes', function ($atts, $item, $args, $depth) {
    if (!empty($args->theme_location) && $args->theme_location === 'footer_legal') {
        $atts['class'] = 'main-footer__legal-link';

        return $atts;
    }

    if ($depth > 0) {
        $atts['class'] = 'sub-menu__link';

        return $atts;
    }

    $menuClass = !empty($args->menu_class) ? getBEMBlockName($args->menu_class) : 'menu';
    $atts['class'] = $menuClass . '__link';

    if ($item->current) {
        $atts['class'] .= ' ' . $menuClass . '__link--current';
    }

    return $atts;
}, 10, 4);

class Custom_Walker_Nav_Menu extends Walker_Nav_Menu
{
    public function start_lvl(&$output, $depth = 0, $args = null): void
    {
        $indent = str_repeat("\t", $depth);

        if ($depth === 0) {
            $output .= "\n$indent<div class=\"sub-menu\"><ul class=\"sub-menu__list\">\n";
        } else {
            $output .= "\n$indent<ul class=\"sub-menu\">\n";
        }
    }

    public function end_lvl(&$output, $depth = 0, $args = null): void
    {
        $indent = str_repeat("\t", $depth);

        if ($depth === 0) {
            $output .= "$indent</ul></div>\n";
        } else {
            $output .= "$indent</ul>\n";
        }
    }
}

class Fishka_Top_Menu_Walker extends Walker_Nav_Menu
{
    public function start_lvl(&$output, $depth = 0, $args = null)
    {
        $indent = str_repeat("\t", $depth);

        $class = $depth === 0
            ? 'top-menu__submenu'
            : 'top-menu__subsubmenu';

        $output .= "\n{$indent}<ul class=\"" . esc_attr($class) . "\">\n";
    }

    public function end_lvl(&$output, $depth = 0, $args = null)
    {
        $indent = str_repeat("\t", $depth);
        $output .= "{$indent}</ul>\n";
    }

    public function start_el(&$output, $item, $depth = 0, $args = null, $id = 0)
    {
        $classes = empty($item->classes) ? [] : (array)$item->classes;
        $has_children = in_array('menu-item-has-children', $classes, true);

        if ($depth === 0) {
            $item_classes = ['top-menu__item'];
            $link_class = 'top-menu__link';
        } else {
            $item_classes = ['top-menu__subitem'];
            $link_class = 'top-menu__sublink';
        }

        if ($has_children) {
            $item_classes[] = $depth === 0
                ? 'top-menu__item--parent'
                : 'top-menu__subitem--parent';
        }

        foreach ($classes as $class) {
            if (
                str_starts_with($class, 'menu-hide-') ||
                str_starts_with($class, 'is-') ||
                $class === 'current-menu-item' ||
                $class === 'current-menu-ancestor'
            ) {
                $item_classes[] = $class;
            }
        }

        $output .= '<li class="' . esc_attr(implode(' ', $item_classes)) . '">';

        $atts = [
            'href' => !empty($item->url) ? $item->url : '',
            'class' => $link_class,
        ];

        if (!empty($item->target)) {
            $atts['target'] = $item->target;
            $atts['rel'] = 'noopener noreferrer';
        }

        if (!empty($item->attr_title)) {
            $atts['title'] = $item->attr_title;
        }

        $attributes = '';

        foreach ($atts as $attr => $value) {
            if ($value === '') {
                continue;
            }

            $attributes .= ' ' . $attr . '="' . esc_attr($value) . '"';
        }

        $title = apply_filters('the_title', $item->title, $item->ID);

        $output .= '<a' . $attributes . '>';
        $output .= esc_html($title);

        if ($has_children && $depth === 0) {
            $output .= '<svg class="top-menu__link-icon" aria-hidden="true" width="11" height="6">';
            $output .= '<use xlink:href="' . esc_url(getSvgSpriteUrl()) . '#chevron"/>';
            $output .= '</svg>';
        }

        $output .= '</a>';
    }

    public function end_el(&$output, $item, $depth = 0, $args = null)
    {
        $output .= "</li>\n";
    }
}


class Fishka_Main_Menu_Walker extends Walker_Nav_Menu
{
    private array $submenu_parents = [];

    public function display_element($element, &$children_elements, $max_depth, $depth, $args, &$output): void
    {
        if (!$element) {
            return;
        }

        $id_field = $this->db_fields['id'];
        $element->has_children = !empty($children_elements[$element->{$id_field}]);

        parent::display_element($element, $children_elements, $max_depth, $depth, $args, $output);
    }

    public function start_lvl(&$output, $depth = 0, $args = null): void
    {
        $indent = str_repeat("\t", $depth);
        $parent = $this->submenu_parents[$depth] ?? null;
        $parent_title = $parent ? apply_filters('the_title', $parent->title, $parent->ID) : '';

        if ($depth === 0) {
            $output .= "\n{$indent}<div class=\"main-menu__dropdown main-menu__dropdown--level-1\">\n";
//            $output .= "{$indent}<div class=\"main-menu__dropdown-inner\">\n";

            if (!empty($parent_title)) {
                $output .= "{$indent}<p class=\"main-menu__dropdown-title\">" . esc_html($parent_title) . "</p>\n";
            }

            $output .= "{$indent}<ul class=\"main-menu__sublist main-menu__sublist--level-1\">\n";

            return;
        }

        if ($depth === 1) {
            $output .= "\n{$indent}<div class=\"main-menu__flyout main-menu__flyout--level-2\">\n";

            if (!empty($parent_title)) {
                $output .= "{$indent}<p class=\"main-menu__flyout-title\">" . esc_html($parent_title) . "</p>\n";
            }

            $output .= "{$indent}<div class=\"main-menu__flyout-inner\">\n";
            $output .= "{$indent}<ul class=\"main-menu__sublist main-menu__sublist--level-2\">\n";

            return;
        }

        $output .= "\n{$indent}<ul class=\"main-menu__sublist main-menu__sublist--level-" . esc_attr($depth + 1) . "\">\n";
    }

    public function end_lvl(&$output, $depth = 0, $args = null): void
    {
        $indent = str_repeat("\t", $depth);

        if ($depth === 0) {
            $output .= "{$indent}</ul>\n";
//            $output .= "{$indent}</div>\n";
            $output .= "{$indent}</div>\n";

            return;
        }

        if ($depth === 1) {
            $output .= "{$indent}</ul>\n";
            $output .= "{$indent}</div>\n";
            $output .= "{$indent}</div>\n";

            return;
        }

        $output .= "{$indent}</ul>\n";
    }

    public function start_el(&$output, $item, $depth = 0, $args = null, $id = 0): void
    {
        $has_children = !empty($item->has_children);

        if ($has_children) {
            $this->submenu_parents[$depth] = $item;
        }

        $item_classes = $this->get_item_classes($item, $depth, $has_children);
        $link_class = $this->get_link_class($depth);

        $output .= '<li class="' . esc_attr(implode(' ', $item_classes)) . '">';

        $atts = [
            'href' => !empty($item->url) ? $item->url : '',
            'class' => $link_class,
        ];

        if (!empty($item->target)) {
            $atts['target'] = $item->target;
            $atts['rel'] = 'noopener noreferrer';
        }

        if (!empty($item->attr_title)) {
            $atts['title'] = $item->attr_title;
        }

        if ($has_children) {
            $atts['aria-haspopup'] = 'true';
        }

        $attributes = '';

        foreach ($atts as $attr => $value) {
            if ($value === '') {
                continue;
            }

            $attributes .= ' ' . $attr . '="' . esc_attr($value) . '"';
        }

        $title = apply_filters('the_title', $item->title, $item->ID);

        $output .= '<a' . $attributes . '>';
//        $output .= '<span class="' . esc_attr($this->get_link_text_class($depth)) . '">' . esc_html($title) . '</span>';
        $output .= esc_html($title);

        if ($has_children) {
            $output .= $this->get_link_icon($depth);
        }

        $output .= '</a>';
    }

    public function end_el(&$output, $item, $depth = 0, $args = null): void
    {
        $output .= "</li>\n";
    }

    private function get_item_classes($item, int $depth, bool $has_children): array
    {
        if ($depth === 0) {
            $classes = ['main-menu__item'];
        } elseif ($depth === 1) {
            $classes = ['main-menu__subitem', 'main-menu__subitem--level-1'];
        } else {
            $classes = ['main-menu__subitem', 'main-menu__subitem--level-' . $depth];
        }

        if ($has_children) {
            $classes[] = $depth === 0 ? 'main-menu__item--parent' : 'main-menu__subitem--parent';
        }

        $custom_classes = empty($item->classes) ? [] : (array)$item->classes;

        foreach ($custom_classes as $custom_class) {
            if (
                strpos($custom_class, 'menu-hide-') === 0 ||
                in_array($custom_class, ['current-menu-item', 'current-menu-parent', 'current-menu-ancestor'], true)
            ) {
                $classes[] = $custom_class;
            }
        }

        return $classes;
    }

    private function get_link_class(int $depth): string
    {
        if ($depth === 0) {
            return 'main-menu__link';
        }

        if ($depth === 1) {
            return 'main-menu__sublink main-menu__sublink--level-1';
        }

        return 'main-menu__sublink main-menu__sublink--level-' . $depth;
    }

//    private function get_link_text_class(int $depth): string
//    {
//        if ($depth === 0) {
//            return 'main-menu__link-text';
//        }
//
//        return 'main-menu__sublink-text';
//    }

    private function get_link_icon(int $depth): string
    {
        if ($depth === 0) {
            return '<svg class="main-menu__link-icon" aria-hidden="true" width="11" height="6"><use xlink:href="' . esc_url(getSvgSpriteUrl()) . '#chevron"/></svg>';
        }

        return '<svg class="main-menu__sublink-icon" aria-hidden="true" width="11" height="6"><use xlink:href="' . esc_url(getSvgSpriteUrl()) . '#chevron"/></svg>';
    }
}

class Fishka_Footer_Menu_Walker extends Walker_Nav_Menu
{
    public function start_lvl(&$output, $depth = 0, $args = null): void
    {
        if ($depth === 0) {
            $output .= '<ul class="main-footer__nav-list">';
        }
    }

    public function end_lvl(&$output, $depth = 0, $args = null): void
    {
        if ($depth === 0) {
            $output .= '</ul>';
        }
    }

    public function start_el(&$output, $item, $depth = 0, $args = null, $id = 0): void
    {
        $title = apply_filters('the_title', $item->title, $item->ID);
        $classes = !empty($item->classes) ? array_filter($item->classes) : [];
        $is_column_title = in_array('footer-column-title', $classes, true);

        if ($depth === 0) {
            if (!$is_column_title) {
                return;
            }

            $output .= '<div class="main-footer__nav-column">';
            $output .= $this->render_column_title($item, $title);

            return;
        }

        $output .= '<li class="main-footer__nav-item">';
        $output .= '<a class="main-footer__nav-link" href="' . esc_url($item->url) . '"';

        if (!empty($item->target)) {
            $output .= ' target="' . esc_attr($item->target) . '"';
        }

        if (!empty($item->xfn)) {
            $output .= ' rel="' . esc_attr($item->xfn) . '"';
        }

        $output .= '>' . esc_html($title) . '</a>';
    }

    /**
     * Renders a footer column title as plain heading or title-styled link.
     */
    private function render_column_title(object $item, string $title): string
    {
        $url = trim((string) ($item->url ?? ''));
        $has_link = $url !== ''
            && $url !== '#'
            && !preg_match('#^https?://$#', $url);

        if (!$has_link) {
            return '<h3 class="main-footer__nav-title title-m">' . esc_html($title) . '</h3>';
        }

        $attributes = [
            'class="main-footer__nav-title title-m"',
            'href="' . esc_url($url) . '"',
        ];

        if (!empty($item->target)) {
            $attributes[] = 'target="' . esc_attr($item->target) . '"';
        }

        if (!empty($item->xfn)) {
            $attributes[] = 'rel="' . esc_attr($item->xfn) . '"';
        }

        return '<a ' . implode(' ', $attributes) . '>' . esc_html($title) . '</a>';
    }

    public function end_el(&$output, $item, $depth = 0, $args = null): void
    {
        if ($depth === 0) {
            $classes = !empty($item->classes) ? array_filter($item->classes) : [];

            if (in_array('footer-column-title', $classes, true)) {
                $output .= '</div>';
            }

            return;
        }

        $output .= '</li>';
    }
}