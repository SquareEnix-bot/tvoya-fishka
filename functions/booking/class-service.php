<?php

/**
 * Booking domain rules — availability, soft-hold, overlap prevention, status transitions.
 * All booking decisions live here (not in the Telegram bot).
 */

if (!defined('ABSPATH')) {
    exit;
}

final class Fishka_Booking_Service
{
    public const STATUSES = ['pending', 'confirmed', 'rejected', 'cancelled', 'expired'];
    public const CANCELABLE = ['pending', 'confirmed'];
    public const BLOCKING = ['pending', 'confirmed'];

    /**
     * @return list<object>
     */
    public static function available_tables(string $date, string $slot_type, ?string $slot_id = null): array
    {
        [$start, $end] = self::resolve_window($slot_type, $slot_id);
        if ($start === null || $end === null) {
            return [];
        }

        $available = [];
        foreach (Fishka_Booking_Repository::list_active_tables() as $table) {
            if (self::table_is_free((int) $table->id, $date, $start, $end)) {
                $available[] = $table;
            }
        }

        return $available;
    }

    /**
     * @param array{
     *   table_id:int,
     *   telegram_user_id:int,
     *   telegram_username?:string,
     *   players:int,
     *   booking_date:string,
     *   slot_type:string,
     *   slot_id?:string
     * } $input
     * @return object|WP_Error
     */
    public static function create_request(array $input)
    {
        $table_id = (int) ($input['table_id'] ?? 0);
        $telegram_user_id = (int) ($input['telegram_user_id'] ?? 0);
        $players = (int) ($input['players'] ?? 0);
        $date = (string) ($input['booking_date'] ?? '');
        $slot_type = (string) ($input['slot_type'] ?? '');
        $slot_id = isset($input['slot_id']) ? (string) $input['slot_id'] : null;

        if ($telegram_user_id <= 0) {
            return new WP_Error('fishka_booking_user', __('Telegram user id is required.', 'fishka'), ['status' => 400]);
        }

        if (!preg_match('/^\d{4}-\d{2}-\d{2}$/', $date)) {
            return new WP_Error('fishka_booking_date', __('Invalid booking date.', 'fishka'), ['status' => 400]);
        }

        $today = wp_date('Y-m-d');
        if ($date < $today) {
            return new WP_Error('fishka_booking_past', __('Cannot book a past date.', 'fishka'), ['status' => 400]);
        }

        $table = Fishka_Booking_Repository::get_table($table_id);
        if (!$table || !(int) $table->is_active) {
            return new WP_Error('fishka_booking_table', __('Table not found.', 'fishka'), ['status' => 404]);
        }

        if ($players < 1 || $players > (int) $table->capacity) {
            return new WP_Error(
                'fishka_booking_players',
                sprintf(
                    /* translators: %d: table capacity */
                    __('Players must be between 1 and %d.', 'fishka'),
                    (int) $table->capacity
                ),
                ['status' => 400]
            );
        }

        [$start, $end] = self::resolve_window($slot_type, $slot_id);
        if ($start === null || $end === null) {
            return new WP_Error('fishka_booking_slot', __('Invalid slot.', 'fishka'), ['status' => 400]);
        }

        self::expire_stale_holds();

        if (!self::table_is_free($table_id, $date, $start, $end)) {
            return new WP_Error('fishka_booking_overlap', __('Table is not available for that slot.', 'fishka'), ['status' => 409]);
        }

        $hold_minutes = Fishka_Booking_Settings::soft_hold_minutes();
        // Site-local mysql time for consistency with current_time() / expire queries.
        $hold_expires_local = wp_date('Y-m-d H:i:s', time() + ($hold_minutes * MINUTE_IN_SECONDS));

        $id = Fishka_Booking_Repository::insert_booking([
            'table_id' => $table_id,
            'telegram_user_id' => $telegram_user_id,
            'telegram_username' => sanitize_text_field((string) ($input['telegram_username'] ?? '')),
            'players' => $players,
            'booking_date' => $date,
            'slot_type' => $slot_type === 'full_day' ? 'full_day' : 'time',
            'start_time' => $start,
            'end_time' => $end,
            'status' => 'pending',
            'hold_expires_at' => $hold_expires_local,
        ]);

        if ($id <= 0) {
            return new WP_Error('fishka_booking_insert', __('Could not create booking.', 'fishka'), ['status' => 500]);
        }

        // Re-check race: if another pending/confirmed slipped in, expire this one.
        if (!self::table_is_free($table_id, $date, $start, $end, $id)) {
            Fishka_Booking_Repository::update_booking($id, [
                'status' => 'expired',
                'hold_expires_at' => null,
            ]);
            return new WP_Error('fishka_booking_overlap', __('Table is not available for that slot.', 'fishka'), ['status' => 409]);
        }

        $booking = Fishka_Booking_Repository::get_booking($id);
        if (!$booking) {
            return new WP_Error('fishka_booking_insert', __('Could not create booking.', 'fishka'), ['status' => 500]);
        }

        /**
         * Fires after a pending booking request is created.
         *
         * @param object $booking
         */
        do_action('fishka_booking_created', $booking);

        return $booking;
    }

    /**
     * @return object|WP_Error
     */
    public static function cancel(int $booking_id, int $telegram_user_id)
    {
        $booking = Fishka_Booking_Repository::get_booking($booking_id);
        if (!$booking) {
            return new WP_Error('fishka_booking_missing', __('Booking not found.', 'fishka'), ['status' => 404]);
        }

        if ((int) $booking->telegram_user_id !== $telegram_user_id) {
            return new WP_Error('fishka_booking_forbidden', __('Not your booking.', 'fishka'), ['status' => 403]);
        }

        if (!in_array($booking->status, self::CANCELABLE, true)) {
            return new WP_Error('fishka_booking_state', __('Booking cannot be cancelled.', 'fishka'), ['status' => 409]);
        }

        Fishka_Booking_Repository::update_booking($booking_id, [
            'status' => 'cancelled',
            'hold_expires_at' => null,
        ]);

        $updated = Fishka_Booking_Repository::get_booking($booking_id);
        do_action('fishka_booking_status_changed', $updated, $booking->status, 'cancelled');

        return $updated;
    }

    /**
     * @return object|WP_Error
     */
    public static function approve(int $booking_id, string $admin_note = '')
    {
        return self::transition_admin($booking_id, 'confirmed', $admin_note);
    }

    /**
     * @return object|WP_Error
     */
    public static function reject(int $booking_id, string $admin_note = '')
    {
        return self::transition_admin($booking_id, 'rejected', $admin_note);
    }

    /**
     * @return object|WP_Error
     */
    private static function transition_admin(int $booking_id, string $to, string $admin_note)
    {
        $booking = Fishka_Booking_Repository::get_booking($booking_id);
        if (!$booking) {
            return new WP_Error('fishka_booking_missing', __('Booking not found.', 'fishka'), ['status' => 404]);
        }

        if ($booking->status !== 'pending') {
            return new WP_Error('fishka_booking_state', __('Only pending bookings can be decided.', 'fishka'), ['status' => 409]);
        }

        if ($to === 'confirmed') {
            self::expire_stale_holds();
            if (!self::table_is_free(
                (int) $booking->table_id,
                (string) $booking->booking_date,
                (string) $booking->start_time,
                (string) $booking->end_time,
                $booking_id
            )) {
                return new WP_Error('fishka_booking_overlap', __('Table is no longer free; reject or wait.', 'fishka'), ['status' => 409]);
            }
        }

        $fields = [
            'status' => $to,
            'hold_expires_at' => null,
        ];
        if ($admin_note !== '') {
            $fields['admin_note'] = sanitize_textarea_field($admin_note);
        }

        Fishka_Booking_Repository::update_booking($booking_id, $fields);
        $updated = Fishka_Booking_Repository::get_booking($booking_id);
        do_action('fishka_booking_status_changed', $updated, 'pending', $to);

        return $updated;
    }

    public static function expire_stale_holds(): int
    {
        $now = current_time('mysql');
        $expired = Fishka_Booking_Repository::list_expired_pending($now);
        $count = 0;

        foreach ($expired as $booking) {
            Fishka_Booking_Repository::update_booking((int) $booking->id, [
                'status' => 'expired',
                'hold_expires_at' => null,
            ]);
            $updated = Fishka_Booking_Repository::get_booking((int) $booking->id);
            do_action('fishka_booking_status_changed', $updated, 'pending', 'expired');
            $count++;
        }

        return $count;
    }

    public static function table_is_free(
        int $table_id,
        string $date,
        string $start,
        string $end,
        ?int $ignore_booking_id = null
    ): bool {
        $existing = Fishka_Booking_Repository::get_blocking_bookings($table_id, $date);

        foreach ($existing as $row) {
            if ($ignore_booking_id !== null && (int) $row->id === $ignore_booking_id) {
                continue;
            }

            if (self::ranges_overlap($start, $end, (string) $row->start_time, (string) $row->end_time)) {
                return false;
            }
        }

        return true;
    }

    /**
     * @return array{0:?string,1:?string}
     */
    public static function resolve_window(string $slot_type, ?string $slot_id): array
    {
        if ($slot_type === 'full_day') {
            $window = Fishka_Booking_Settings::business_day_window();
            return [$window['start'], $window['end']];
        }

        if ($slot_type !== 'time' || $slot_id === null || $slot_id === '') {
            return [null, null];
        }

        $slot = Fishka_Booking_Settings::find_slot($slot_id);
        if (!$slot) {
            return [null, null];
        }

        return [$slot['start'], $slot['end']];
    }

    public static function ranges_overlap(string $a_start, string $a_end, string $b_start, string $b_end): bool
    {
        return $a_start < $b_end && $b_start < $a_end;
    }

    /**
     * @return array<string, mixed>
     */
    public static function present(object $booking): array
    {
        $table = Fishka_Booking_Repository::get_table((int) $booking->table_id);

        return [
            'id' => (int) $booking->id,
            'table_id' => (int) $booking->table_id,
            'table_name' => $table ? (string) $table->name : '',
            'table_capacity' => $table ? (int) $table->capacity : 0,
            'telegram_user_id' => (int) $booking->telegram_user_id,
            'telegram_username' => (string) $booking->telegram_username,
            'players' => (int) $booking->players,
            'booking_date' => (string) $booking->booking_date,
            'slot_type' => (string) $booking->slot_type,
            'start_time' => (string) $booking->start_time,
            'end_time' => (string) $booking->end_time,
            'status' => (string) $booking->status,
            'hold_expires_at' => $booking->hold_expires_at ? (string) $booking->hold_expires_at : null,
            'admin_note' => isset($booking->admin_note) ? (string) $booking->admin_note : '',
            'created_at' => (string) $booking->created_at,
            'updated_at' => (string) $booking->updated_at,
        ];
    }
}
