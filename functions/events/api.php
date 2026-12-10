<?php

if (!defined('ABSPATH')) {
    exit;
}

if (!function_exists('fishka_uk_month_genitive')) {
    function fishka_uk_month_genitive(int $month): string
    {
        $months = [
            1 => 'січня',
            2 => 'лютого',
            3 => 'березня',
            4 => 'квітня',
            5 => 'травня',
            6 => 'червня',
            7 => 'липня',
            8 => 'серпня',
            9 => 'вересня',
            10 => 'жовтня',
            11 => 'листопада',
            12 => 'грудня',
        ];

        return $months[$month] ?? '';
    }
}

/**
 * ISO-week schedule shaped for schedule/hero/contacts consumers.
 *
 * @param DateTimeInterface|string|null $week_start Monday or any day in the week (site TZ).
 * @return array{
 *   week_label: string,
 *   standing_hours: string,
 *   days: list<array{
 *     weekday: string,
 *     date: string,
 *     hours: string,
 *     events: list<array<string, string>>
 *   }>,
 *   week_start?: string
 * }
 */
function fishka_events_get_week($week_start = null): array
{
    if (is_string($week_start) && $week_start !== '') {
        $parsed = DateTimeImmutable::createFromFormat('Y-m-d', $week_start, wp_timezone());
        $week_start = $parsed ?: null;
    }

    $monday = Fishka_Events_Query::resolve_week_start(
        $week_start instanceof DateTimeInterface ? $week_start : null
    );
    $posts = Fishka_Events_Query::posts_for_week($monday);

    return Fishka_Events_Presenter::week_from_posts($posts, $monday);
}

/**
 * Earliest published event with start_at >= now.
 *
 * @return array{label: string, day: string, month: string, time: string, title: string}
 */
function fishka_events_get_next_event_card(): array
{
    return Fishka_Events_Presenter::next_event_card(Fishka_Events_Query::next_upcoming_post());
}

function fishka_events_get_standing_hours(): string
{
    return Fishka_Events_Standing_Hours::get();
}

/**
 * @return int|null Null when capacity is unlimited / N/A.
 */
function fishka_events_remaining_capacity(int $post_id): ?int
{
    $capacity = (int) get_post_meta($post_id, 'fishka_capacity', true);
    if ($capacity <= 0) {
        return null;
    }

    $taken = (int) get_post_meta($post_id, 'fishka_seats_taken', true);

    return max(0, $capacity - $taken);
}

function fishka_events_can_book(int $post_id): bool
{
    /**
     * Whether a guest may book this event (phase-2 stub).
     *
     * @param bool $can
     * @param int  $post_id
     */
    return (bool) apply_filters('fishka_events_can_book', true, $post_id);
}

/**
 * Fire booking lifecycle hooks (no-op helpers for phase 2 callers).
 *
 * @param array<string, mixed> $payload
 */
function fishka_events_before_book(int $post_id, array $payload = []): void
{
    do_action('fishka_events_before_book', $post_id, $payload);
}

/**
 * @param array<string, mixed> $payload
 */
function fishka_events_booked(int $post_id, array $payload = []): void
{
    do_action('fishka_events_booked', $post_id, $payload);
}

/**
 * @param array<string, mixed> $payload
 */
function fishka_events_booking_cancelled(int $post_id, array $payload = []): void
{
    do_action('fishka_events_booking_cancelled', $post_id, $payload);
}

function fishka_events_has_published(): bool
{
    return Fishka_Events_Query::has_any_published();
}
