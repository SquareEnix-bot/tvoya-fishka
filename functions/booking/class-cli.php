<?php

/**
 * WP-CLI helpers for local Telegram webhook wiring (no tokens printed).
 *
 * Commands:
 * - wp fishka-booking-doctor
 * - wp fishka-booking-set-webhook <https://public-host>
 * - wp fishka-booking-webhook-info
 */

if (!defined('ABSPATH')) {
    exit;
}

final class Fishka_Booking_Cli
{
    public static function init(): void
    {
        if (!defined('WP_CLI') || !WP_CLI) {
            return;
        }

        WP_CLI::add_command('fishka-booking-doctor', [self::class, 'doctor']);
        WP_CLI::add_command('fishka-booking-set-webhook', [self::class, 'set_webhook']);
        WP_CLI::add_command('fishka-booking-webhook-info', [self::class, 'webhook_info']);
    }

    /**
     * Check booking env + DB readiness without printing secret values.
     *
     * ## EXAMPLES
     *
     *     wp fishka-booking-doctor
     */
    public static function doctor(): void
    {
        Fishka_Booking_Schema::install();
        Fishka_Booking_Seed::maybe_seed();

        $token = Fishka_Booking_Settings::bot_token();
        $secret = Fishka_Booking_Settings::webhook_secret();
        $admin = Fishka_Booking_Settings::admin_chat_id();

        WP_CLI::log('Theme: ' . get_stylesheet());
        WP_CLI::log('TELEGRAM_BOT_TOKEN: ' . self::mask_status($token));
        WP_CLI::log('TELEGRAM_WEBHOOK_SECRET: ' . self::mask_status($secret));
        WP_CLI::log('TELEGRAM_ADMIN_CHAT_ID: ' . self::mask_status($admin));
        WP_CLI::log('Tables seeded: ' . Fishka_Booking_Repository::count_tables());
        WP_CLI::log('Webhook path: /wp-json/fishka/v1/telegram/webhook');
        WP_CLI::log('Local site: ' . home_url('/'));

        if (!Fishka_Booking_Telegram::is_configured()) {
            WP_CLI::warning('Bot token missing or REPLACE_ME — set env then ddev restart.');
            return;
        }

        WP_CLI::success('Token looks set. Next: ddev share → wp fishka-booking-set-webhook <public-https-url>');
    }

    /**
     * Register Telegram webhook against a public tunnel base URL (ddev share / ngrok).
     *
     * ## OPTIONS
     *
     * <base_url>
     * : Public https origin only, e.g. https://abc123.ngrok-free.app (no path).
     *
     * ## EXAMPLES
     *
     *     wp fishka-booking-set-webhook https://abc123.ngrok-free.app
     *
     * @param array<int, string> $args
     */
    public static function set_webhook(array $args): void
    {
        $base = isset($args[0]) ? untrailingslashit(trim($args[0])) : '';
        if ($base === '' || !preg_match('#^https://#i', $base)) {
            WP_CLI::error('Pass a public https base URL, e.g. https://xxxx.ngrok-free.app');
        }

        if (!Fishka_Booking_Telegram::is_configured()) {
            WP_CLI::error('TELEGRAM_BOT_TOKEN is not set (or is REPLACE_ME).');
        }

        $secret = Fishka_Booking_Settings::webhook_secret();
        if ($secret === '' || $secret === 'REPLACE_ME') {
            WP_CLI::error('TELEGRAM_WEBHOOK_SECRET is not set (or is REPLACE_ME).');
        }

        $url = $base . '/wp-json/fishka/v1/telegram/webhook';
        WP_CLI::log('Setting webhook → ' . $url);

        $result = Fishka_Booking_Telegram::set_webhook($url, $secret);
        if ($result === null) {
            WP_CLI::error('Telegram API request failed (network or invalid token).');
        }

        if (empty($result['ok'])) {
            $desc = isset($result['description']) ? (string) $result['description'] : 'unknown error';
            WP_CLI::error('Telegram rejected setWebhook: ' . $desc);
        }

        WP_CLI::success('Webhook set. Smoke-test: open the bot in Telegram and send /start');
    }

    /**
     * Show Telegram getWebhookInfo (URL only; no token).
     *
     * ## EXAMPLES
     *
     *     wp fishka-booking-webhook-info
     */
    public static function webhook_info(): void
    {
        if (!Fishka_Booking_Telegram::is_configured()) {
            WP_CLI::error('TELEGRAM_BOT_TOKEN is not set (or is REPLACE_ME).');
        }

        $result = Fishka_Booking_Telegram::request('getWebhookInfo');
        if ($result === null || empty($result['ok']) || !isset($result['result']) || !is_array($result['result'])) {
            WP_CLI::error('Could not fetch webhook info.');
        }

        $info = $result['result'];
        WP_CLI::log('url: ' . (string) ($info['url'] ?? ''));
        WP_CLI::log('has_custom_certificate: ' . (!empty($info['has_custom_certificate']) ? 'yes' : 'no'));
        WP_CLI::log('pending_update_count: ' . (string) ($info['pending_update_count'] ?? '0'));
        if (!empty($info['last_error_message'])) {
            WP_CLI::warning('last_error_message: ' . (string) $info['last_error_message']);
            WP_CLI::log('last_error_date: ' . (string) ($info['last_error_date'] ?? ''));
        } else {
            WP_CLI::success('No last_error_message from Telegram.');
        }
    }

    private static function mask_status(string $value): string
    {
        if ($value === '') {
            return 'MISSING';
        }
        if ($value === 'REPLACE_ME') {
            return 'PLACEHOLDER (REPLACE_ME)';
        }

        return 'set (' . strlen($value) . ' chars)';
    }
}
