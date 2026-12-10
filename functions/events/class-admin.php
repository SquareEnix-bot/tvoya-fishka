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
        update_post_meta($post_id, 'fishka_capacity', isset($_POST['fishka_capacity']) ? absint($_POST['fishka_capacity']) : 0);
        update_post_meta($post_id, 'fishka_seats_taken', isset($_POST['fishka_seats_taken']) ? absint($_POST['fishka_seats_taken']) : 0);

        $signup = !empty($_POST['fishka_signup_required']);
        $badge_newcomer = !empty($_POST['fishka_badge_newcomer']);
        $badge_no_signup = !empty($_POST['fishka_badge_no_signup']);

        // Auto-suggest “No signup” badge when signup is off and no badge was chosen.
        if (!$signup && !$badge_newcomer && !$badge_no_signup) {
            $badge_no_signup = true;
        }

        update_post_meta($post_id, 'fishka_signup_required', $signup);
        update_post_meta($post_id, 'fishka_badge_newcomer', $badge_newcomer);
        update_post_meta($post_id, 'fishka_badge_no_signup', $badge_no_signup);

        $link_url = isset($_POST['fishka_link_url']) ? esc_url_raw(wp_unslash($_POST['fishka_link_url'])) : '';
        $link_label = isset($_POST['fishka_link_label']) ? sanitize_text_field(wp_unslash($_POST['fishka_link_label'])) : '';
        $status_note = isset($_POST['fishka_status_note']) ? sanitize_text_field(wp_unslash($_POST['fishka_status_note'])) : '';

        update_post_meta($post_id, 'fishka_link_url', $link_url);
        update_post_meta($post_id, 'fishka_link_label', $link_label);
        update_post_meta($post_id, 'fishka_status_note', $status_note);
    }

    public static function columns(array $columns): array
    {
        $new = [];
        foreach ($columns as $key => $label) {
            $new[$key] = $label;
            if ($key === 'title') {
                $new['fishka_start'] = __('Start', 'fishka');
                $new['fishka_signup'] = __('Signup', 'fishka');
                $new['fishka_seats'] = __('Seats', 'fishka');
            }
        }

        return $new;
    }

    public static function column_content(string $column, int $post_id): void
    {
        if ($column === 'fishka_start') {
            $start = (string) get_post_meta($post_id, 'fishka_start_at', true);
            echo $start !== '' ? esc_html($start) : '—';
            return;
        }

        if ($column === 'fishka_signup') {
            echo !empty(get_post_meta($post_id, 'fishka_signup_required', true))
                ? esc_html__('Yes', 'fishka')
                : esc_html__('No', 'fishka');
            return;
        }

        if ($column === 'fishka_seats') {
            $capacity = (int) get_post_meta($post_id, 'fishka_capacity', true);
            $taken = (int) get_post_meta($post_id, 'fishka_seats_taken', true);
            if ($capacity <= 0) {
                echo '—';
                return;
            }
            echo esc_html($taken . '/' . $capacity);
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
