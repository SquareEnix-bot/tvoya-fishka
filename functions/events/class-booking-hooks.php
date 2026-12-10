<?php

/**
 * Phase-2 booking rails only — no public UI.
 *
 * Future outline:
 * - CPT `fishka_booking` (event_id, name, phone/email, status) or custom table
 * - On confirm: increment `fishka_seats_taken`; reject when full
 * - Front modal on signup_required events
 *
 * Filters/actions:
 * - fishka_events_can_book
 * - fishka_events_before_book
 * - fishka_events_booked
 * - fishka_events_booking_cancelled
 */

if (!defined('ABSPATH')) {
    exit;
}

final class Fishka_Events_Booking_Hooks
{
    public static function init(): void
    {
        // Stubs registered so third parties can attach early.
        add_filter('fishka_events_can_book', [self::class, 'default_can_book'], 10, 2);
    }

    public static function default_can_book(bool $can, int $post_id): bool
    {
        if (get_post_type($post_id) !== Fishka_Events_Cpt::POST_TYPE) {
            return false;
        }

        if (get_post_status($post_id) !== 'publish') {
            return false;
        }

        if (!(bool) get_post_meta($post_id, 'fishka_signup_required', true)) {
            return false;
        }

        $remaining = fishka_events_remaining_capacity($post_id);
        if ($remaining === null) {
            return true;
        }

        return $remaining > 0;
    }
}
