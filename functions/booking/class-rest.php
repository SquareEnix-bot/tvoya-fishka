<?php

/**
 * REST surface for Telegram webhook + booking ops used by bot/admin tooling.
 */

if (!defined('ABSPATH')) {
    exit;
}

final class Fishka_Booking_Rest
{
    public const NAMESPACE = 'fishka/v1';

    public static function init(): void
    {
        add_action('rest_api_init', [self::class, 'register_routes']);
    }

    public static function register_routes(): void
    {
        register_rest_route(self::NAMESPACE, '/telegram/webhook', [
            [
                'methods' => WP_REST_Server::CREATABLE,
                'callback' => [self::class, 'telegram_webhook'],
                'permission_callback' => [self::class, 'verify_telegram_webhook'],
            ],
        ]);

        register_rest_route(self::NAMESPACE, '/booking/availability', [
            [
                'methods' => WP_REST_Server::READABLE,
                'callback' => [self::class, 'availability'],
                'permission_callback' => [self::class, 'verify_bot_or_manage'],
                'args' => [
                    'date' => [
                        'required' => true,
                        'type' => 'string',
                        'sanitize_callback' => 'sanitize_text_field',
                    ],
                    'slot_type' => [
                        'required' => true,
                        'type' => 'string',
                        'sanitize_callback' => 'sanitize_key',
                    ],
                    'slot_id' => [
                        'required' => false,
                        'type' => 'string',
                        'sanitize_callback' => 'sanitize_key',
                    ],
                ],
            ],
        ]);

        register_rest_route(self::NAMESPACE, '/booking/requests', [
            [
                'methods' => WP_REST_Server::CREATABLE,
                'callback' => [self::class, 'create_request'],
                'permission_callback' => [self::class, 'verify_bot_or_manage'],
            ],
        ]);

        register_rest_route(self::NAMESPACE, '/booking/me', [
            [
                'methods' => WP_REST_Server::READABLE,
                'callback' => [self::class, 'my_bookings'],
                'permission_callback' => [self::class, 'verify_bot_or_manage'],
                'args' => [
                    'telegram_user_id' => [
                        'required' => true,
                        'type' => 'integer',
                    ],
                ],
            ],
        ]);

        register_rest_route(self::NAMESPACE, '/booking/(?P<id>\d+)/cancel', [
            [
                'methods' => WP_REST_Server::CREATABLE,
                'callback' => [self::class, 'cancel'],
                'permission_callback' => [self::class, 'verify_bot_or_manage'],
                'args' => [
                    'id' => [
                        'required' => true,
                        'type' => 'integer',
                    ],
                ],
            ],
        ]);

        register_rest_route(self::NAMESPACE, '/booking/(?P<id>\d+)/approve', [
            [
                'methods' => WP_REST_Server::CREATABLE,
                'callback' => [self::class, 'approve'],
                'permission_callback' => [self::class, 'can_manage'],
                'args' => [
                    'id' => [
                        'required' => true,
                        'type' => 'integer',
                    ],
                ],
            ],
        ]);

        register_rest_route(self::NAMESPACE, '/booking/(?P<id>\d+)/reject', [
            [
                'methods' => WP_REST_Server::CREATABLE,
                'callback' => [self::class, 'reject'],
                'permission_callback' => [self::class, 'can_manage'],
                'args' => [
                    'id' => [
                        'required' => true,
                        'type' => 'integer',
                    ],
                ],
            ],
        ]);

        register_rest_route(self::NAMESPACE, '/booking/admin', [
            [
                'methods' => WP_REST_Server::READABLE,
                'callback' => [self::class, 'admin_list'],
                'permission_callback' => [self::class, 'can_manage'],
            ],
        ]);
    }

    public static function can_manage(): bool
    {
        return current_user_can(Fishka_Events_Roles::manage_cap()) || current_user_can('manage_options');
    }

    public static function verify_telegram_webhook(WP_REST_Request $request): bool
    {
        $secret = Fishka_Booking_Settings::webhook_secret();
        if ($secret === '' || $secret === 'REPLACE_ME') {
            // Allow local scaffolding without secret; still reject empty production token setups later.
            return true;
        }

        $header = (string) $request->get_header('x_telegram_bot_api_secret_token');
        return hash_equals($secret, $header);
    }

    public static function verify_bot_or_manage(WP_REST_Request $request): bool
    {
        if (self::can_manage()) {
            return true;
        }

        $secret = Fishka_Booking_Settings::webhook_secret();
        if ($secret === '' || $secret === 'REPLACE_ME') {
            return true;
        }

        $header = (string) $request->get_header('x_fishka_bot_secret');
        if ($header !== '' && hash_equals($secret, $header)) {
            return true;
        }

        return self::verify_telegram_webhook($request);
    }

    public static function telegram_webhook(WP_REST_Request $request): WP_REST_Response
    {
        $update = $request->get_json_params();
        if (!is_array($update)) {
            return new WP_REST_Response(['ok' => false, 'error' => 'invalid json'], 400);
        }

        Fishka_Booking_Service::expire_stale_holds();
        Fishka_Booking_Bot::handle_update($update);

        return new WP_REST_Response(['ok' => true], 200);
    }

    public static function availability(WP_REST_Request $request): WP_REST_Response|WP_Error
    {
        Fishka_Booking_Service::expire_stale_holds();

        $date = (string) $request->get_param('date');
        $slot_type = (string) $request->get_param('slot_type');
        $slot_id = $request->get_param('slot_id');
        $slot_id = is_string($slot_id) ? $slot_id : null;

        $tables = Fishka_Booking_Service::available_tables($date, $slot_type, $slot_id);
        $payload = array_map(static function ($table) {
            return [
                'id' => (int) $table->id,
                'name' => (string) $table->name,
                'capacity' => (int) $table->capacity,
            ];
        }, $tables);

        return new WP_REST_Response([
            'date' => $date,
            'slot_type' => $slot_type,
            'slot_id' => $slot_id,
            'tables' => $payload,
        ]);
    }

    public static function create_request(WP_REST_Request $request): WP_REST_Response|WP_Error
    {
        $params = $request->get_json_params();
        if (!is_array($params)) {
            $params = $request->get_params();
        }

        $result = Fishka_Booking_Service::create_request($params);
        if (is_wp_error($result)) {
            return $result;
        }

        return new WP_REST_Response(Fishka_Booking_Service::present($result), 201);
    }

    public static function my_bookings(WP_REST_Request $request): WP_REST_Response
    {
        Fishka_Booking_Service::expire_stale_holds();
        $telegram_user_id = (int) $request->get_param('telegram_user_id');
        $rows = Fishka_Booking_Repository::list_for_telegram_user($telegram_user_id);

        return new WP_REST_Response([
            'bookings' => array_map([Fishka_Booking_Service::class, 'present'], $rows),
        ]);
    }

    public static function cancel(WP_REST_Request $request): WP_REST_Response|WP_Error
    {
        $params = $request->get_json_params();
        if (!is_array($params)) {
            $params = $request->get_params();
        }

        $telegram_user_id = (int) ($params['telegram_user_id'] ?? 0);
        $result = Fishka_Booking_Service::cancel((int) $request['id'], $telegram_user_id);
        if (is_wp_error($result)) {
            return $result;
        }

        return new WP_REST_Response(Fishka_Booking_Service::present($result));
    }

    public static function approve(WP_REST_Request $request): WP_REST_Response|WP_Error
    {
        $params = $request->get_json_params();
        $note = is_array($params) ? (string) ($params['admin_note'] ?? '') : '';
        $result = Fishka_Booking_Service::approve((int) $request['id'], $note);
        if (is_wp_error($result)) {
            return $result;
        }

        return new WP_REST_Response(Fishka_Booking_Service::present($result));
    }

    public static function reject(WP_REST_Request $request): WP_REST_Response|WP_Error
    {
        $params = $request->get_json_params();
        $note = is_array($params) ? (string) ($params['admin_note'] ?? '') : '';
        $result = Fishka_Booking_Service::reject((int) $request['id'], $note);
        if (is_wp_error($result)) {
            return $result;
        }

        return new WP_REST_Response(Fishka_Booking_Service::present($result));
    }

    public static function admin_list(WP_REST_Request $request): WP_REST_Response
    {
        Fishka_Booking_Service::expire_stale_holds();
        $status = (string) $request->get_param('status');
        $args = ['limit' => 100];
        if ($status !== '') {
            $args['status'] = $status;
        }

        $rows = Fishka_Booking_Repository::list_admin($args);

        return new WP_REST_Response([
            'bookings' => array_map([Fishka_Booking_Service::class, 'present'], $rows),
        ]);
    }
}
