<?php

if (!defined('ABSPATH')) {
    exit;
}

final class Fishka_Events_Admin
{
    public static function init(): void
    {
        add_action('add_meta_boxes', [self::class, 'register_meta_boxes']);
        add_action('save_post_' . Fishka_Events_Cpt::POST_TYPE, [self::class, 'save_meta'], 10, 2);
        add_filter('manage_' . Fishka_Events_Cpt::POST_TYPE . '_posts_columns', [self::class, 'columns']);
        add_action('manage_' . Fishka_Events_Cpt::POST_TYPE . '_posts_custom_column', [self::class, 'column_content'], 10, 2);
        add_filter('manage_edit-' . Fishka_Events_Cpt::POST_TYPE . '_sortable_columns', [self::class, 'sortable_columns']);
        add_action('pre_get_posts', [self::class, 'sort_by_start']);
    }

    public static function register_meta_boxes(): void
    {
        add_meta_box(
            'fishka_event_details',
            __('Event Details', 'fishka'),
            [self::class, 'render_meta_box'],
            Fishka_Events_Cpt::POST_TYPE,
            'normal',
            'high'
        );
    }

    public static function render_meta_box(WP_Post $post): void
    {
        wp_nonce_field('fishka_event_meta', 'fishka_event_meta_nonce');

        $meta = [];
        foreach (Fishka_Events_Meta::KEYS as $key) {
            $meta[$key] = get_post_meta($post->ID, $key, true);
        }

        include FISHKA_EVENTS_DIR . '/views/meta-box-details.php';
    }

    public static function save_meta(int $post_id, WP_Post $post): void
    {
        if (!isset($_POST['fishka_event_meta_nonce']) || !wp_verify_nonce(sanitize_text_field(wp_unslash($_POST['fishka_event_meta_nonce'])), 'fishka_event_meta')) {
            return;
        }

        if (defined('DOING_AUTOSAVE') && DOING_AUTOSAVE) {
            return;
        }

        if (!current_user_can('edit_post', $post_id)) {
            return;
        }

        $start = isset($_POST['fishka_start_at'])
            ? Fishka_Events_Meta::sanitize_datetime(wp_unslash($_POST['fishka_start_at']))
            : '';
        $end = isset($_POST['fishka_end_at'])
            ? Fishka_Events_Meta::sanitize_datetime(wp_unslash($_POST['fishka_end_at']))
            : '';

        update_post_meta($post_id, 'fishka_start_at', $start);
        update_post_meta($post_id, 'fishka_end_at', $end);
        update_post_meta($post_id, 'fishka_badge_newcomer', !empty($_POST['fishka_badge_newcomer']));
        // Booking / seats / CTA meta stay registered for feature/booking — not edited here.
    }

    public static function columns(array $columns): array
    {
        $new = [];
        foreach ($columns as $key => $label) {
            $new[$key] = $label;
            if ($key === 'title') {
                $new['fishka_start'] = __('Start', 'fishka');
            }
        }

        return $new;
    }

    public static function column_content(string $column, int $post_id): void
    {
        if ($column === 'fishka_start') {
            $start = (string) get_post_meta($post_id, 'fishka_start_at', true);
            echo $start !== '' ? esc_html($start) : '—';
        }
    }

    public static function sortable_columns(array $columns): array
    {
        $columns['fishka_start'] = 'fishka_start_at';
        return $columns;
    }

    public static function sort_by_start(WP_Query $query): void
    {
        if (!is_admin() || !$query->is_main_query()) {
            return;
        }

        if ($query->get('post_type') !== Fishka_Events_Cpt::POST_TYPE) {
            return;
        }

        if ($query->get('orderby') !== 'fishka_start_at') {
            return;
        }

        $query->set('meta_key', 'fishka_start_at');
        $query->set('orderby', 'meta_value');
    }
}
