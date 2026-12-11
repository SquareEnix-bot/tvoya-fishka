<?php

/**
 * Low-level DB access for tables + bookings.
 */

if (!defined('ABSPATH')) {
    exit;
}

final class Fishka_Booking_Repository
{
    /**
     * @return list<object>
     */
    public static function list_active_tables(): array
    {
        global $wpdb;
        $table = Fishka_Booking_Schema::tables_table();

        // phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared
        $rows = $wpdb->get_results(
            "SELECT * FROM {$table} WHERE is_active = 1 ORDER BY sort_order ASC, id ASC"
        );

        return is_array($rows) ? $rows : [];
    }

    public static function get_table(int $table_id): ?object
    {
        global $wpdb;
        $table = Fishka_Booking_Schema::tables_table();

        $row = $wpdb->get_row(
            $wpdb->prepare("SELECT * FROM {$table} WHERE id = %d", $table_id)
        );

        return $row ?: null;
    }

    public static function count_tables(): int
    {
        global $wpdb;
        $table = Fishka_Booking_Schema::tables_table();

        // phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared
        return (int) $wpdb->get_var("SELECT COUNT(*) FROM {$table}");
    }

    /**
     * @param array{name:string,capacity:int,sort_order?:int,is_active?:int} $data
     */
    public static function insert_table(array $data): int
    {
        global $wpdb;

        $wpdb->insert(
            Fishka_Booking_Schema::tables_table(),
            [
                'name' => $data['name'],
                'capacity' => (int) $data['capacity'],
                'is_active' => isset($data['is_active']) ? (int) $data['is_active'] : 1,
                'sort_order' => isset($data['sort_order']) ? (int) $data['sort_order'] : 0,
            ],
            ['%s', '%d', '%d', '%d']
        );

        return (int) $wpdb->insert_id;
    }

    public static function get_booking(int $id): ?object
    {
        global $wpdb;
        $table = Fishka_Booking_Schema::bookings_table();

        $row = $wpdb->get_row(
            $wpdb->prepare("SELECT * FROM {$table} WHERE id = %d", $id)
        );

        return $row ?: null;
    }

    /**
     * Active occupancy rows for a table/date (pending soft-hold + confirmed).
     *
     * @return list<object>
     */
    public static function get_blocking_bookings(int $table_id, string $date): array
    {
        global $wpdb;
        $table = Fishka_Booking_Schema::bookings_table();
        $now = current_time('mysql');

        $rows = $wpdb->get_results(
            $wpdb->prepare(
                "SELECT * FROM {$table}
				WHERE table_id = %d
					AND booking_date = %s
					AND (
						status = 'confirmed'
						OR (status = 'pending' AND (hold_expires_at IS NULL OR hold_expires_at > %s))
					)
				ORDER BY start_time ASC, id ASC",
                $table_id,
                $date,
                $now
            )
        );

        return is_array($rows) ? $rows : [];
    }

    /**
     * @param array<string, mixed> $data
     */
    public static function insert_booking(array $data): int
    {
        global $wpdb;

        $wpdb->insert(
            Fishka_Booking_Schema::bookings_table(),
            [
                'table_id' => (int) $data['table_id'],
                'telegram_user_id' => (int) $data['telegram_user_id'],
                'telegram_username' => (string) ($data['telegram_username'] ?? ''),
                'players' => (int) $data['players'],
                'booking_date' => (string) $data['booking_date'],
                'slot_type' => (string) $data['slot_type'],
                'start_time' => $data['start_time'] ?? null,
                'end_time' => $data['end_time'] ?? null,
                'status' => (string) ($data['status'] ?? 'pending'),
                'hold_expires_at' => $data['hold_expires_at'] ?? null,
            ],
            ['%d', '%d', '%s', '%d', '%s', '%s', '%s', '%s', '%s', '%s']
        );

        return (int) $wpdb->insert_id;
    }

    /**
     * @param array<string, mixed> $fields
     */
    public static function update_booking(int $id, array $fields): bool
    {
        global $wpdb;

        if ($fields === []) {
            return false;
        }

        $formats = [];
        foreach ($fields as $key => $value) {
            $formats[] = is_int($value) ? '%d' : '%s';
        }

        $updated = $wpdb->update(
            Fishka_Booking_Schema::bookings_table(),
            $fields,
            ['id' => $id],
            $formats,
            ['%d']
        );

        return $updated !== false;
    }

    /**
     * @return list<object>
     */
    public static function list_for_telegram_user(int $telegram_user_id, array $statuses = []): array
    {
        global $wpdb;
        $table = Fishka_Booking_Schema::bookings_table();

        if ($statuses === []) {
            $rows = $wpdb->get_results(
                $wpdb->prepare(
                    "SELECT * FROM {$table}
					WHERE telegram_user_id = %d
					ORDER BY booking_date DESC, start_time DESC, id DESC
					LIMIT 20",
                    $telegram_user_id
                )
            );

            return is_array($rows) ? $rows : [];
        }

        $placeholders = implode(',', array_fill(0, count($statuses), '%s'));
        $params = array_merge([$telegram_user_id], $statuses);

        // phpcs:ignore WordPress.DB.PreparedSQLPlaceholders.UnfinishedPrepare, WordPress.DB.PreparedSQL.InterpolatedNotPrepared
        $sql = $wpdb->prepare(
            "SELECT * FROM {$table}
			WHERE telegram_user_id = %d AND status IN ({$placeholders})
			ORDER BY booking_date DESC, start_time DESC, id DESC
			LIMIT 20",
            ...$params
        );

        $rows = $wpdb->get_results($sql);

        return is_array($rows) ? $rows : [];
    }

    /**
     * @return list<object>
     */
    public static function list_admin(array $args = []): array
    {
        global $wpdb;
        $table = Fishka_Booking_Schema::bookings_table();
        $status = isset($args['status']) ? (string) $args['status'] : '';
        $limit = isset($args['limit']) ? max(1, min(200, (int) $args['limit'])) : 50;

        if ($status !== '') {
            $rows = $wpdb->get_results(
                $wpdb->prepare(
                    "SELECT * FROM {$table}
					WHERE status = %s
					ORDER BY created_at DESC, id DESC
					LIMIT %d",
                    $status,
                    $limit
                )
            );
        } else {
            $rows = $wpdb->get_results(
                $wpdb->prepare(
                    "SELECT * FROM {$table}
					ORDER BY FIELD(status, 'pending', 'confirmed', 'rejected', 'cancelled', 'expired'), created_at DESC
					LIMIT %d",
                    $limit
                )
            );
        }

        return is_array($rows) ? $rows : [];
    }

    /**
     * @return list<object>
     */
    public static function list_expired_pending(string $now_mysql): array
    {
        global $wpdb;
        $table = Fishka_Booking_Schema::bookings_table();

        $rows = $wpdb->get_results(
            $wpdb->prepare(
                "SELECT * FROM {$table}
				WHERE status = 'pending'
					AND hold_expires_at IS NOT NULL
					AND hold_expires_at <= %s
				ORDER BY id ASC
				LIMIT 100",
                $now_mysql
            )
        );

        return is_array($rows) ? $rows : [];
    }
}
