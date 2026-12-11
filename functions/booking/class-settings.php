<?php

/**
 * Booking + Telegram runtime settings (env-backed secrets, WP options for ops).
 */

if (!defined('ABSPATH')) {
    exit;
}

final class Fishka_Booking_Settings
{
    public const OPTION_SOFT_HOLD_MINUTES = 'fishka_booking_soft_hold_minutes';
    public const OPTION_SLOT_DEFS = 'fishka_booking_slot_defs';
    public const OPTION_BUSINESS_HOURS = 'fishka_booking_business_hours';

    public static function bot_token(): string
    {
        return fishka_env('TELEGRAM_BOT_TOKEN');
    }

    public static function webhook_secret(): string
    {
        return fishka_env('TELEGRAM_WEBHOOK_SECRET');
    }

    public static function admin_chat_id(): string
    {
        return fishka_env('TELEGRAM_ADMIN_CHAT_ID');
    }

    public static function soft_hold_minutes(): int
    {
        $minutes = (int) get_option(self::OPTION_SOFT_HOLD_MINUTES, 30);
        return max(5, min(240, $minutes > 0 ? $minutes : 30));
    }

    /**
     * Named time slots for a booking day (local wall clock).
     *
     * @return list<array{id:string,label:string,start:string,end:string}>
     */
    public static function time_slots(): array
    {
        $stored = get_option(self::OPTION_SLOT_DEFS, null);
        if (is_array($stored) && $stored !== []) {
            return array_values($stored);
        }

        return [
            [
                'id' => 'afternoon',
                'label' => '14:00–17:00',
                'start' => '14:00:00',
                'end' => '17:00:00',
            ],
            [
                'id' => 'evening',
                'label' => '17:00–20:00',
                'start' => '17:00:00',
                'end' => '20:00:00',
            ],
            [
                'id' => 'night',
                'label' => '20:00–23:00',
                'start' => '20:00:00',
                'end' => '23:00:00',
            ],
        ];
    }

    /**
     * Full-day window used when slot_type = full_day.
     *
     * @return array{start:string,end:string}
     */
    public static function business_day_window(): array
    {
        $stored = get_option(self::OPTION_BUSINESS_HOURS, null);
        if (is_array($stored) && isset($stored['start'], $stored['end'])) {
            return [
                'start' => (string) $stored['start'],
                'end' => (string) $stored['end'],
            ];
        }

        return [
            'start' => '14:00:00',
            'end' => '23:00:00',
        ];
    }

    public static function find_slot(string $slot_id): ?array
    {
        foreach (self::time_slots() as $slot) {
            if ($slot['id'] === $slot_id) {
                return $slot;
            }
        }

        return null;
    }
}
