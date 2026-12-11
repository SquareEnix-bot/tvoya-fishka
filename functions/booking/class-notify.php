<?php

/**
 * Notify Telegram user + admin on booking lifecycle events.
 */

if (!defined('ABSPATH')) {
    exit;
}

final class Fishka_Booking_Notify
{
    public static function init(): void
    {
        add_action('fishka_booking_created', [self::class, 'on_created']);
        add_action('fishka_booking_status_changed', [self::class, 'on_status_changed'], 10, 3);
        add_action('fishka_booking_expire_cron', [Fishka_Booking_Service::class, 'expire_stale_holds']);

        if (!wp_next_scheduled('fishka_booking_expire_cron')) {
            wp_schedule_event(time() + MINUTE_IN_SECONDS, 'hourly', 'fishka_booking_expire_cron');
        }
    }

    public static function on_created(object $booking): void
    {
        $presented = Fishka_Booking_Service::present($booking);
        $admin_chat = Fishka_Booking_Settings::admin_chat_id();

        if ($admin_chat !== '') {
            Fishka_Booking_Telegram::send_message(
                $admin_chat,
                self::format_admin_new($presented)
            );
        }
    }

    public static function on_status_changed(?object $booking, string $from, string $to): void
    {
        if (!$booking) {
            return;
        }

        $presented = Fishka_Booking_Service::present($booking);
        $user_id = (string) $presented['telegram_user_id'];

        $text = match ($to) {
            'confirmed' => self::format_user_status($presented, '✅ Бронювання підтверджено.'),
            'rejected' => self::format_user_status($presented, '❌ Бронювання відхилено.'),
            'cancelled' => self::format_user_status($presented, '↩️ Бронювання скасовано.'),
            'expired' => self::format_user_status($presented, '⌛ Час очікування вичерпано — запит прострочено.'),
            default => '',
        };

        if ($text !== '' && $user_id !== '0') {
            Fishka_Booking_Telegram::send_message($user_id, $text);
        }
    }

    /**
     * @param array<string, mixed> $b
     */
    private static function format_admin_new(array $b): string
    {
        $user = $b['telegram_username'] !== ''
            ? '@' . $b['telegram_username']
            : 'id ' . $b['telegram_user_id'];

        return sprintf(
            "🆕 Новий запит #%d\n%s · %s\nСтіл: %s (%d осіб)\nГість: %s\nСтатус: pending (soft-hold)",
            $b['id'],
            $b['booking_date'],
            self::slot_label($b),
            $b['table_name'],
            $b['players'],
            $user
        );
    }

    /**
     * @param array<string, mixed> $b
     */
    private static function format_user_status(array $b, string $headline): string
    {
        return sprintf(
            "%s\n#%d · %s · %s\nСтіл: %s · %d осіб",
            $headline,
            $b['id'],
            $b['booking_date'],
            self::slot_label($b),
            $b['table_name'],
            $b['players']
        );
    }

    /**
     * @param array<string, mixed> $b
     */
    private static function slot_label(array $b): string
    {
        if (($b['slot_type'] ?? '') === 'full_day') {
            return 'весь день';
        }

        $start = substr((string) ($b['start_time'] ?? ''), 0, 5);
        $end = substr((string) ($b['end_time'] ?? ''), 0, 5);

        return $start . '–' . $end;
    }
}
