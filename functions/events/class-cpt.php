<?php

if (!defined('ABSPATH')) {
    exit;
}

final class Fishka_Events_Cpt
{
    public const POST_TYPE = 'fishka_event';
    public const TAXONOMY = 'fishka_event_tag';

    public static function init(): void
    {
        add_action('init', [self::class, 'register']);
    }

    public static function register(): void
    {
        register_post_type(
            self::POST_TYPE,
            [
                'labels' => [
                    'name' => 'Події',
                    'singular_name' => 'Подія',
                    'add_new' => 'Додати подію',
                    'add_new_item' => 'Додати подію',
                    'edit_item' => 'Редагувати подію',
                    'new_item' => 'Нова подія',
                    'view_item' => 'Переглянути подію',
                    'search_items' => 'Шукати події',
                    'not_found' => 'Подій не знайдено',
                    'not_found_in_trash' => 'У кошику подій немає',
                    'all_items' => 'Усі події',
                    'menu_name' => 'Події',
                ],
                'public' => true,
                'publicly_queryable' => true,
                'show_ui' => true,
                'show_in_menu' => true,
                'show_in_rest' => true,
                'has_archive' => false,
                'rewrite' => ['slug' => 'event'],
                'menu_icon' => 'dashicons-calendar-alt',
                'menu_position' => 20,
                'supports' => ['title', 'editor', 'excerpt', 'thumbnail'],
                'capability_type' => 'post',
            ]
        );

        register_taxonomy(
            self::TAXONOMY,
            self::POST_TYPE,
            [
                'labels' => [
                    'name' => 'Теги подій',
                    'singular_name' => 'Тег події',
                    'search_items' => 'Шукати теги',
                    'all_items' => 'Усі теги',
                    'edit_item' => 'Редагувати тег',
                    'update_item' => 'Оновити тег',
                    'add_new_item' => 'Додати тег',
                    'new_item_name' => 'Новий тег',
                    'menu_name' => 'Теги',
                ],
                'public' => true,
                'hierarchical' => false,
                'show_ui' => true,
                'show_in_rest' => true,
                'show_admin_column' => true,
                'rewrite' => ['slug' => 'event-tag'],
            ]
        );

        self::ensure_default_terms();
    }

    private static function ensure_default_terms(): void
    {
        $defaults = ['Ігротека', 'MTG', 'Настілки'];

        foreach ($defaults as $name) {
            if (!term_exists($name, self::TAXONOMY)) {
                wp_insert_term($name, self::TAXONOMY);
            }
        }
    }
}
