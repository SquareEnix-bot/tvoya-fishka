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
                    'name' => __('Events', 'fishka'),
                    'singular_name' => __('Event', 'fishka'),
                    'add_new' => __('Add Event', 'fishka'),
                    'add_new_item' => __('Add Event', 'fishka'),
                    'edit_item' => __('Edit Event', 'fishka'),
                    'new_item' => __('New Event', 'fishka'),
                    'view_item' => __('View Event', 'fishka'),
                    'search_items' => __('Search Events', 'fishka'),
                    'not_found' => __('No events found', 'fishka'),
                    'not_found_in_trash' => __('No events found in Trash', 'fishka'),
                    'all_items' => __('All Events', 'fishka'),
                    'menu_name' => __('Events', 'fishka'),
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
                'capability_type' => ['fishka_event', 'fishka_events'],
                'map_meta_cap' => true,
            ]
        );

        register_taxonomy(
            self::TAXONOMY,
            self::POST_TYPE,
            [
                'labels' => [
                    'name' => __('Event Tags', 'fishka'),
                    'singular_name' => __('Event Tag', 'fishka'),
                    'search_items' => __('Search Tags', 'fishka'),
                    'all_items' => __('All Tags', 'fishka'),
                    'edit_item' => __('Edit Tag', 'fishka'),
                    'update_item' => __('Update Tag', 'fishka'),
                    'add_new_item' => __('Add Tag', 'fishka'),
                    'new_item_name' => __('New Tag', 'fishka'),
                    'menu_name' => __('Tags', 'fishka'),
                ],
                'public' => true,
                'hierarchical' => false,
                'show_ui' => true,
                'show_in_rest' => true,
                'show_admin_column' => true,
                'rewrite' => ['slug' => 'event-tag'],
                'capabilities' => [
                    'manage_terms' => 'manage_fishka_event_tags',
                    'edit_terms' => 'edit_fishka_event_tags',
                    'delete_terms' => 'delete_fishka_event_tags',
                    'assign_terms' => 'assign_fishka_event_tags',
                ],
            ]
        );

        self::ensure_default_terms();
    }

    private static function ensure_default_terms(): void
    {
        // Content terms (Ukrainian club vocabulary); not UI chrome.
        $defaults = ['Ігротека', 'MTG', 'Настілки'];

        foreach ($defaults as $name) {
            if (!term_exists($name, self::TAXONOMY)) {
                wp_insert_term($name, self::TAXONOMY);
            }
        }
    }
}
