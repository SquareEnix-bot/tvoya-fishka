<?php

/**
 * Seed placeholder club tables when empty.
 */

if (!defined('ABSPATH')) {
    exit;
}

final class Fishka_Booking_Seed
{
    public static function init(): void
    {
        add_action('admin_init', [self::class, 'maybe_seed']);
        add_action('rest_api_init', [self::class, 'maybe_seed']);
    }

    public static function maybe_seed(): void
    {
        if (Fishka_Booking_Repository::count_tables() > 0) {
            return;
        }

        self::seed_tables();
    }

    public static function seed_tables(): void
    {
        $placeholders = [
            ['name' => 'Стіл 1', 'capacity' => 4, 'sort_order' => 10],
            ['name' => 'Стіл 2', 'capacity' => 4, 'sort_order' => 20],
            ['name' => 'Стіл 3', 'capacity' => 6, 'sort_order' => 30],
            ['name' => 'Стіл 4', 'capacity' => 6, 'sort_order' => 40],
            ['name' => 'Великий стіл', 'capacity' => 8, 'sort_order' => 50],
        ];

        foreach ($placeholders as $row) {
            Fishka_Booking_Repository::insert_table($row);
        }
    }
}
