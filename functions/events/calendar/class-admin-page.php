<?php

if (!defined('ABSPATH')) {
    exit;
}

final class Fishka_Events_Calendar_Admin
{
    public const PAGE_SLUG = 'fishka-calendar';

    public static function init(): void
    {
        // Early so Calendar sits above Club Hours / Import in the Events menu.
        add_action('admin_menu', [self::class, 'register_submenu'], 9);
        add_action('admin_enqueue_scripts', [self::class, 'enqueue']);
    }

    public static function register_submenu(): void
    {
        $parent = 'edit.php?post_type=' . Fishka_Events_Cpt::POST_TYPE;
        add_submenu_page(
            $parent,
            __('Calendar', 'fishka'),
            __('Calendar', 'fishka'),
            Fishka_Events_Roles::manage_cap(),
            self::PAGE_SLUG,
            [self::class, 'render_page']
        );

        // Move Calendar to the top of custom items (after CPT defaults).
        global $submenu;
        if (empty($submenu[$parent]) || !is_array($submenu[$parent])) {
            return;
        }

        $calendar = null;
        $rest = [];
        foreach ($submenu[$parent] as $item) {
            if (($item[2] ?? '') === self::PAGE_SLUG) {
                $calendar = $item;
                continue;
            }
            $rest[] = $item;
        }
        if ($calendar === null) {
            return;
        }

        // Insert after "All Events" / first CPT link when present.
        $out = [];
        $inserted = false;
        foreach ($rest as $index => $item) {
            $out[] = $item;
            if (!$inserted && $index === 0) {
                $out[] = $calendar;
                $inserted = true;
            }
        }
        if (!$inserted) {
            array_unshift($out, $calendar);
        }
        $submenu[$parent] = $out;
    }

    public static function enqueue(string $hook): void
    {
        if ($hook !== 'fishka_event_page_' . self::PAGE_SLUG) {
            return;
        }

        $base = get_template_directory_uri() . '/functions/events/assets/calendar';
        $path = FISHKA_EVENTS_DIR . '/assets/calendar';
        $ver = FISHKA_EVENTS_VERSION;

        wp_enqueue_style(
            'fishka-admin-fonts',
            'https://fonts.googleapis.com/css2?family=Golos+Text:wght@400;500;600;700&family=Unbounded:wght@400;500;600;700&display=swap',
            [],
            null
        );

        $css = $path . '/admin-calendar.css';
        wp_enqueue_style(
            'fishka-admin-calendar',
            $base . '/admin-calendar.css',
            ['fishka-admin-fonts'],
            file_exists($css) ? (string) filemtime($css) : $ver
        );

        $js = $path . '/admin-calendar.js';
        wp_enqueue_script(
            'fishka-admin-calendar',
            $base . '/admin-calendar.js',
            [],
            file_exists($js) ? (string) filemtime($js) : $ver,
            true
        );

        $tags = get_terms([
            'taxonomy' => Fishka_Events_Cpt::TAXONOMY,
            'hide_empty' => false,
        ]);
        $tag_list = [];
        if (!is_wp_error($tags)) {
            foreach ($tags as $term) {
                $tag_list[] = [
                    'id' => (int) $term->term_id,
                    'name' => $term->name,
                    'slug' => $term->slug,
                ];
            }
        }

        wp_localize_script('fishka-admin-calendar', 'fishkaCalendar', [
            'restUrl' => esc_url_raw(rest_url('fishka/v1/calendar')),
            'nonce' => wp_create_nonce('wp_rest'),
            'timezone' => wp_timezone_string() ?: 'Europe/Kyiv',
            'tags' => $tag_list,
            'i18n' => [
                'week' => __('Week', 'fishka'),
                'month' => __('Month', 'fishka'),
                'today' => __('Today', 'fishka'),
                'prev' => __('Previous', 'fishka'),
                'next' => __('Next', 'fishka'),
                'newEvent' => __('New event', 'fishka'),
                'editEvent' => __('Edit event', 'fishka'),
                'title' => __('Title', 'fishka'),
                'tag' => __('Tag', 'fishka'),
                'start' => __('Start', 'fishka'),
                'end' => __('End', 'fishka'),
                'status' => __('Status', 'fishka'),
                'publish' => __('Publish', 'fishka'),
                'draft' => __('Draft', 'fishka'),
                'capacity' => __('Capacity (0 = unlimited)', 'fishka'),
                'seatsTaken' => __('Seats taken', 'fishka'),
                'signupRequired' => __('Signup required', 'fishka'),
                'forNewcomers' => __('For newcomers', 'fishka'),
                'noSignupBadge' => __('No signup (badge)', 'fishka'),
                'ctaUrl' => __('CTA URL', 'fishka'),
                'ctaLabel' => __('CTA label', 'fishka'),
                'placesNote' => __('Places note (optional)', 'fishka'),
                'save' => __('Save', 'fishka'),
                'delete' => __('Delete', 'fishka'),
                'cancel' => __('Cancel', 'fishka'),
                'loading' => __('Loading…', 'fishka'),
                'error' => __('Something went wrong.', 'fishka'),
                'confirmDelete' => __('Delete this event?', 'fishka'),
                'noTag' => __('No tag', 'fishka'),
                'clickSlot' => __('Click an empty slot to create an event.', 'fishka'),
            ],
            'weekdays' => [
                __('Monday', 'fishka'),
                __('Tuesday', 'fishka'),
                __('Wednesday', 'fishka'),
                __('Thursday', 'fishka'),
                __('Friday', 'fishka'),
                __('Saturday', 'fishka'),
                __('Sunday', 'fishka'),
            ],
        ]);
    }

    public static function render_page(): void
    {
        if (!current_user_can(Fishka_Events_Roles::manage_cap())) {
            wp_die(esc_html__('Forbidden', 'fishka'));
        }
        ?>
		<div class="wrap fishka-calendar-wrap">
			<h1 class="fishka-calendar-wrap__title"><?= esc_html__('Calendar', 'fishka'); ?></h1>
			<p class="fishka-calendar-wrap__hint"><?= esc_html__('Click an empty slot to create an event.', 'fishka'); ?></p>
			<div id="fishka-calendar-app" class="fishka-calendar" aria-live="polite"></div>
		</div>
		<?php
    }
}
