<?php

if (!defined('ABSPATH')) {
    exit;
}

final class Fishka_Events_Meta
{
    public const KEYS = [
        'fishka_start_at',
        'fishka_end_at',
        'fishka_capacity',
        'fishka_seats_taken',
        'fishka_signup_required',
        'fishka_badge_newcomer',
        'fishka_badge_no_signup',
        'fishka_link_url',
        'fishka_link_label',
        'fishka_status_note',
    ];

    public static function init(): void
    {
        add_action('init', [self::class, 'register']);
    }

    public static function register(): void
    {
        $auth = static function (): bool {
            return current_user_can(Fishka_Events_Roles::manage_cap());
        };

        $common = [
            'single' => true,
            'show_in_rest' => true,
            'auth_callback' => $auth,
        ];

        register_post_meta(
            Fishka_Events_Cpt::POST_TYPE,
            'fishka_start_at',
            array_merge($common, [
                'type' => 'string',
                'default' => '',
                'sanitize_callback' => [self::class, 'sanitize_datetime'],
            ])
        );

        register_post_meta(
            Fishka_Events_Cpt::POST_TYPE,
            'fishka_end_at',
            array_merge($common, [
                'type' => 'string',
                'default' => '',
                'sanitize_callback' => [self::class, 'sanitize_datetime'],
            ])
        );

        register_post_meta(
            Fishka_Events_Cpt::POST_TYPE,
            'fishka_capacity',
            array_merge($common, [
                'type' => 'integer',
                'default' => 0,
                'sanitize_callback' => 'absint',
            ])
        );

        register_post_meta(
            Fishka_Events_Cpt::POST_TYPE,
            'fishka_seats_taken',
            array_merge($common, [
                'type' => 'integer',
                'default' => 0,
                'sanitize_callback' => 'absint',
            ])
        );

        foreach (['fishka_signup_required', 'fishka_badge_newcomer', 'fishka_badge_no_signup'] as $bool_key) {
            register_post_meta(
                Fishka_Events_Cpt::POST_TYPE,
                $bool_key,
                array_merge($common, [
                    'type' => 'boolean',
                    'default' => false,
                    'sanitize_callback' => [self::class, 'sanitize_bool'],
                ])
            );
        }

        register_post_meta(
            Fishka_Events_Cpt::POST_TYPE,
            'fishka_link_url',
            array_merge($common, [
                'type' => 'string',
                'default' => '',
                'sanitize_callback' => 'esc_url_raw',
            ])
        );

        register_post_meta(
            Fishka_Events_Cpt::POST_TYPE,
            'fishka_link_label',
            array_merge($common, [
                'type' => 'string',
                'default' => '',
                'sanitize_callback' => 'sanitize_text_field',
            ])
        );

        register_post_meta(
            Fishka_Events_Cpt::POST_TYPE,
            'fishka_status_note',
            array_merge($common, [
                'type' => 'string',
                'default' => '',
                'sanitize_callback' => 'sanitize_text_field',
            ])
        );
    }

    public static function sanitize_datetime($value): string
    {
        $value = is_string($value) ? trim($value) : '';
        if ($value === '') {
            return '';
        }

        // Accept HTML datetime-local (YYYY-MM-DDTHH:MM) or MySQL datetime.
        $value = str_replace('T', ' ', $value);
        if (preg_match('/^\d{4}-\d{2}-\d{2} \d{2}:\d{2}$/', $value)) {
            $value .= ':00';
        }

        $tz = wp_timezone();
        $dt = DateTimeImmutable::createFromFormat('Y-m-d H:i:s', $value, $tz);
        if (!$dt) {
            return '';
        }

        return $dt->format('Y-m-d H:i:s');
    }

    public static function sanitize_bool($value): bool
    {
        return (bool) $value;
    }

    public static function get(int $post_id, string $key, $default = '')
    {
        $value = get_post_meta($post_id, $key, true);
        if ($value === '' || $value === null) {
            return $default;
        }

        return $value;
    }
}
