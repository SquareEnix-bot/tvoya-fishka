<?php

/**
 * Custom tables for club tables + bookings.
 */

if (!defined('ABSPATH')) {
    exit;
}

final class Fishka_Booking_Schema
{
    public const VERSION = 1;
    public const OPTION = 'fishka_booking_db_version';

    public static function tables_table(): string
    {
        global $wpdb;
        return $wpdb->prefix . 'fishka_tables';
    }

    public static function bookings_table(): string
    {
        global $wpdb;
        return $wpdb->prefix . 'fishka_bookings';
    }

    public static function init(): void
    {
        add_action('after_switch_theme', [self::class, 'install']);
        add_action('admin_init', [self::class, 'maybe_upgrade']);
    }

    public static function maybe_upgrade(): void
    {
        if ((int) get_option(self::OPTION, 0) < self::VERSION) {
            self::install();
        }
    }

    public static function install(): void
    {
        global $wpdb;

        require_once ABSPATH . 'wp-admin/includes/upgrade.php';

        $charset = $wpdb->get_charset_collate();
        $tables = self::tables_table();
        $bookings = self::bookings_table();

        $sql_tables = "CREATE TABLE {$tables} (
			id bigint(20) unsigned NOT NULL AUTO_INCREMENT,
			name varchar(191) NOT NULL,
			capacity smallint(5) unsigned NOT NULL DEFAULT 4,
			is_active tinyint(1) NOT NULL DEFAULT 1,
			sort_order smallint(5) unsigned NOT NULL DEFAULT 0,
			created_at datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,
			PRIMARY KEY  (id),
			KEY is_active_sort (is_active, sort_order)
		) {$charset};";

        $sql_bookings = "CREATE TABLE {$bookings} (
			id bigint(20) unsigned NOT NULL AUTO_INCREMENT,
			table_id bigint(20) unsigned NOT NULL,
			telegram_user_id bigint(20) unsigned NOT NULL,
			telegram_username varchar(191) NOT NULL DEFAULT '',
			players smallint(5) unsigned NOT NULL DEFAULT 1,
			booking_date date NOT NULL,
			slot_type varchar(20) NOT NULL,
			start_time time DEFAULT NULL,
			end_time time DEFAULT NULL,
			status varchar(20) NOT NULL DEFAULT 'pending',
			hold_expires_at datetime DEFAULT NULL,
			admin_note text NULL,
			created_at datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,
			updated_at datetime NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
			PRIMARY KEY  (id),
			KEY table_date_status (table_id, booking_date, status),
			KEY telegram_user (telegram_user_id),
			KEY status_hold (status, hold_expires_at)
		) {$charset};";

        dbDelta($sql_tables);
        dbDelta($sql_bookings);

        update_option(self::OPTION, self::VERSION, true);
    }
}
