<?php

/**
 * Thin Telegram conversational client. Calls Fishka_Booking_Service for all rules.
 */

if (!defined('ABSPATH')) {
    exit;
}

final class Fishka_Booking_Bot
{
    private const STATE_TTL = 1800;

    public static function handle_update(array $update): void
    {
        if (isset($update['callback_query']) && is_array($update['callback_query'])) {
            self::handle_callback($update['callback_query']);
            return;
        }

        if (isset($update['message']) && is_array($update['message'])) {
            self::handle_message($update['message']);
        }
    }

    private static function handle_message(array $message): void
    {
        $chat_id = (string) ($message['chat']['id'] ?? '');
        $from = is_array($message['from'] ?? null) ? $message['from'] : [];
        $user_id = (int) ($from['id'] ?? 0);
        $text = trim((string) ($message['text'] ?? ''));

        if ($chat_id === '' || $user_id <= 0) {
            return;
        }

        if ($text === '/start' || $text === '/menu') {
            self::clear_state($user_id);
            self::send_main_menu($chat_id);
            return;
        }

        $state = self::get_state($user_id);
        if (($state['step'] ?? '') === 'players') {
            if (!ctype_digit($text)) {
                Fishka_Booking_Telegram::send_message($chat_id, 'Вкажи кількість гравців числом.');
                return;
            }
            self::finish_players($chat_id, $user_id, $from, (int) $text, $state);
            return;
        }

        Fishka_Booking_Telegram::send_message(
            $chat_id,
            'Натисни /start для меню бронювання столів.'
        );
    }

    private static function handle_callback(array $callback): void
    {
        $id = (string) ($callback['id'] ?? '');
        $data = (string) ($callback['data'] ?? '');
        $message = is_array($callback['message'] ?? null) ? $callback['message'] : [];
        $chat_id = (string) ($message['chat']['id'] ?? '');
        $from = is_array($callback['from'] ?? null) ? $callback['from'] : [];
        $user_id = (int) ($from['id'] ?? 0);

        if ($id !== '') {
            Fishka_Booking_Telegram::answer_callback($id);
        }

        if ($chat_id === '' || $user_id <= 0 || $data === '') {
            return;
        }

        $parts = explode(':', $data);
        $action = $parts[0] ?? '';

        match ($action) {
            'menu' => self::send_main_menu($chat_id),
            'book' => self::start_book($chat_id, $user_id),
            'date' => self::pick_date($chat_id, $user_id, $parts[1] ?? ''),
            'slot' => self::pick_slot($chat_id, $user_id, $parts[1] ?? '', $parts[2] ?? ''),
            'table' => self::pick_table($chat_id, $user_id, (int) ($parts[1] ?? 0)),
            'mine' => self::show_my_bookings($chat_id, $user_id),
            'cancel' => self::cancel_booking($chat_id, $user_id, (int) ($parts[1] ?? 0)),
            default => Fishka_Booking_Telegram::send_message($chat_id, 'Невідома дія. /start'),
        };
    }

    private static function send_main_menu(string $chat_id): void
    {
        Fishka_Booking_Telegram::send_message(
            $chat_id,
            "Твоя Фішка — бронювання столів\nОбери дію:",
            [
                'inline_keyboard' => [
                    [['text' => '📅 Забронювати', 'callback_data' => 'book']],
                    [['text' => '📋 Мої бронювання', 'callback_data' => 'mine']],
                ],
            ]
        );
    }

    private static function start_book(string $chat_id, int $user_id): void
    {
        self::set_state($user_id, ['step' => 'date']);

        $buttons = [];
        $tz = wp_timezone();
        $today = new DateTimeImmutable('today', $tz);

        for ($i = 0; $i < 7; $i++) {
            $day = $today->modify("+{$i} day");
            $iso = $day->format('Y-m-d');
            $label = $day->format('D d.m');
            $buttons[] = [['text' => $label, 'callback_data' => 'date:' . $iso]];
        }

        $buttons[] = [['text' => '« Меню', 'callback_data' => 'menu']];

        Fishka_Booking_Telegram::send_message(
            $chat_id,
            'Обери дату:',
            ['inline_keyboard' => $buttons]
        );
    }

    private static function pick_date(string $chat_id, int $user_id, string $date): void
    {
        if (!preg_match('/^\d{4}-\d{2}-\d{2}$/', $date)) {
            Fishka_Booking_Telegram::send_message($chat_id, 'Некоректна дата.');
            return;
        }

        self::set_state($user_id, [
            'step' => 'slot',
            'booking_date' => $date,
        ]);

        $rows = [
            [['text' => 'Весь день', 'callback_data' => 'slot:full_day:']],
        ];

        foreach (Fishka_Booking_Settings::time_slots() as $slot) {
            $rows[] = [[
                'text' => $slot['label'],
                'callback_data' => 'slot:time:' . $slot['id'],
            ]];
        }
        $rows[] = [['text' => '« Меню', 'callback_data' => 'menu']];

        Fishka_Booking_Telegram::send_message(
            $chat_id,
            "Дата: {$date}\nОбери слот:",
            ['inline_keyboard' => $rows]
        );
    }

    private static function pick_slot(string $chat_id, int $user_id, string $slot_type, string $slot_id): void
    {
        $state = self::get_state($user_id);
        $date = (string) ($state['booking_date'] ?? '');
        if ($date === '') {
            self::start_book($chat_id, $user_id);
            return;
        }

        if ($slot_type !== 'full_day' && $slot_type !== 'time') {
            Fishka_Booking_Telegram::send_message($chat_id, 'Некоректний слот.');
            return;
        }

        self::set_state($user_id, [
            'step' => 'table',
            'booking_date' => $date,
            'slot_type' => $slot_type,
            'slot_id' => $slot_id,
        ]);

        Fishka_Booking_Service::expire_stale_holds();
        $tables = Fishka_Booking_Service::available_tables(
            $date,
            $slot_type,
            $slot_type === 'time' ? $slot_id : null
        );

        if ($tables === []) {
            Fishka_Booking_Telegram::send_message(
                $chat_id,
                'Немає вільних столів на цей слот. Спробуй інший час.',
                [
                    'inline_keyboard' => [
                        [['text' => 'Інша дата', 'callback_data' => 'book']],
                        [['text' => '« Меню', 'callback_data' => 'menu']],
                    ],
                ]
            );
            return;
        }

        $rows = [];
        foreach ($tables as $table) {
            $rows[] = [[
                'text' => sprintf('%s (до %d)', $table->name, (int) $table->capacity),
                'callback_data' => 'table:' . (int) $table->id,
            ]];
        }
        $rows[] = [['text' => '« Меню', 'callback_data' => 'menu']];

        Fishka_Booking_Telegram::send_message(
            $chat_id,
            'Обери стіл:',
            ['inline_keyboard' => $rows]
        );
    }

    private static function pick_table(string $chat_id, int $user_id, int $table_id): void
    {
        $state = self::get_state($user_id);
        $table = Fishka_Booking_Repository::get_table($table_id);
        if (!$table || ($state['booking_date'] ?? '') === '') {
            self::start_book($chat_id, $user_id);
            return;
        }

        self::set_state($user_id, array_merge($state, [
            'step' => 'players',
            'table_id' => $table_id,
        ]));

        Fishka_Booking_Telegram::send_message(
            $chat_id,
            sprintf(
                "Стіл: %s (місткість %d).\nНапиши кількість гравців повідомленням (1–%d).",
                $table->name,
                (int) $table->capacity,
                (int) $table->capacity
            )
        );
    }

    private static function finish_players(string $chat_id, int $user_id, array $from, int $players, array $state): void
    {
        $result = Fishka_Booking_Service::create_request([
            'table_id' => (int) ($state['table_id'] ?? 0),
            'telegram_user_id' => $user_id,
            'telegram_username' => (string) ($from['username'] ?? ''),
            'players' => $players,
            'booking_date' => (string) ($state['booking_date'] ?? ''),
            'slot_type' => (string) ($state['slot_type'] ?? ''),
            'slot_id' => (string) ($state['slot_id'] ?? ''),
        ]);

        self::clear_state($user_id);

        if (is_wp_error($result)) {
            Fishka_Booking_Telegram::send_message(
                $chat_id,
                'Не вдалося створити запит: ' . $result->get_error_message(),
                [
                    'inline_keyboard' => [
                        [['text' => 'Спробувати знову', 'callback_data' => 'book']],
                        [['text' => '« Меню', 'callback_data' => 'menu']],
                    ],
                ]
            );
            return;
        }

        $p = Fishka_Booking_Service::present($result);
        Fishka_Booking_Telegram::send_message(
            $chat_id,
            sprintf(
                "Запит #%d надіслано (pending).\n%s · %s\n%s · %d осіб\nАдмін підтвердить або відхилить — ми повідомимо.",
                $p['id'],
                $p['booking_date'],
                $p['slot_type'] === 'full_day' ? 'весь день' : (substr($p['start_time'], 0, 5) . '–' . substr($p['end_time'], 0, 5)),
                $p['table_name'],
                $p['players']
            ),
            [
                'inline_keyboard' => [
                    [['text' => 'Мої бронювання', 'callback_data' => 'mine']],
                    [['text' => '« Меню', 'callback_data' => 'menu']],
                ],
            ]
        );
    }

    private static function show_my_bookings(string $chat_id, int $user_id): void
    {
        Fishka_Booking_Service::expire_stale_holds();
        $rows = Fishka_Booking_Repository::list_for_telegram_user($user_id);

        if ($rows === []) {
            Fishka_Booking_Telegram::send_message(
                $chat_id,
                'Поки немає бронювань.',
                [
                    'inline_keyboard' => [
                        [['text' => 'Забронювати', 'callback_data' => 'book']],
                        [['text' => '« Меню', 'callback_data' => 'menu']],
                    ],
                ]
            );
            return;
        }

        $lines = ["Твої бронювання:"];
        $buttons = [];

        foreach ($rows as $row) {
            $p = Fishka_Booking_Service::present($row);
            $slot = $p['slot_type'] === 'full_day'
                ? 'весь день'
                : (substr($p['start_time'], 0, 5) . '–' . substr($p['end_time'], 0, 5));
            $lines[] = sprintf(
                '#%d %s %s · %s · %s · %d ос.',
                $p['id'],
                $p['status'],
                $p['booking_date'],
                $slot,
                $p['table_name'],
                $p['players']
            );

            if (in_array($p['status'], Fishka_Booking_Service::CANCELABLE, true)) {
                $buttons[] = [[
                    'text' => 'Скасувати #' . $p['id'],
                    'callback_data' => 'cancel:' . $p['id'],
                ]];
            }
        }

        $buttons[] = [['text' => '« Меню', 'callback_data' => 'menu']];

        Fishka_Booking_Telegram::send_message(
            $chat_id,
            implode("\n", $lines),
            ['inline_keyboard' => $buttons]
        );
    }

    private static function cancel_booking(string $chat_id, int $user_id, int $booking_id): void
    {
        $result = Fishka_Booking_Service::cancel($booking_id, $user_id);
        if (is_wp_error($result)) {
            Fishka_Booking_Telegram::send_message($chat_id, $result->get_error_message());
            return;
        }

        Fishka_Booking_Telegram::send_message(
            $chat_id,
            'Бронювання #' . $booking_id . ' скасовано.',
            [
                'inline_keyboard' => [
                    [['text' => 'Мої бронювання', 'callback_data' => 'mine']],
                    [['text' => '« Меню', 'callback_data' => 'menu']],
                ],
            ]
        );
    }

    private static function state_key(int $user_id): string
    {
        return 'fishka_tg_booking_' . $user_id;
    }

    /**
     * @return array<string, mixed>
     */
    private static function get_state(int $user_id): array
    {
        $state = get_transient(self::state_key($user_id));
        return is_array($state) ? $state : [];
    }

    /**
     * @param array<string, mixed> $state
     */
    private static function set_state(int $user_id, array $state): void
    {
        set_transient(self::state_key($user_id), $state, self::STATE_TTL);
    }

    private static function clear_state(int $user_id): void
    {
        delete_transient(self::state_key($user_id));
    }
}
