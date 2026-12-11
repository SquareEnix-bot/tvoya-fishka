<?php

/**
 * Thin Telegram Bot API client. Secrets from env only.
 */

if (!defined('ABSPATH')) {
    exit;
}

final class Fishka_Booking_Telegram
{
    public static function api_base(): string
    {
        $token = Fishka_Booking_Settings::bot_token();
        if ($token === '' || $token === 'REPLACE_ME') {
            return '';
        }

        return 'https://api.telegram.org/bot' . $token;
    }

    public static function is_configured(): bool
    {
        return self::api_base() !== '';
    }

    /**
     * @param array<string, mixed> $payload
     * @return array<string, mixed>|null
     */
    public static function request(string $method, array $payload = []): ?array
    {
        $base = self::api_base();
        if ($base === '') {
            return null;
        }

        $response = wp_remote_post($base . '/' . $method, [
            'timeout' => 15,
            'headers' => ['Content-Type' => 'application/json'],
            'body' => wp_json_encode($payload),
        ]);

        if (is_wp_error($response)) {
            return null;
        }

        $body = json_decode((string) wp_remote_retrieve_body($response), true);
        return is_array($body) ? $body : null;
    }

    /**
     * @param array<string, mixed>|null $reply_markup
     */
    public static function send_message(string|int $chat_id, string $text, ?array $reply_markup = null): ?array
    {
        $payload = [
            'chat_id' => $chat_id,
            'text' => $text,
            'disable_web_page_preview' => true,
        ];

        if ($reply_markup !== null) {
            $payload['reply_markup'] = $reply_markup;
        }

        return self::request('sendMessage', $payload);
    }

    public static function answer_callback(string $callback_id, string $text = ''): ?array
    {
        $payload = [
            'callback_query_id' => $callback_id,
        ];
        if ($text !== '') {
            $payload['text'] = $text;
        }

        return self::request('answerCallbackQuery', $payload);
    }

    /**
     * Documented helper — call once after token is set (CLI or admin).
     */
    public static function set_webhook(string $url, string $secret): ?array
    {
        return self::request('setWebhook', [
            'url' => $url,
            'secret_token' => $secret,
            'allowed_updates' => ['message', 'callback_query'],
            'drop_pending_updates' => true,
        ]);
    }
}
