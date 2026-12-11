<?php
/**
 * Fishka table booking + Telegram bot (theme-packaged).
 *
 * Booking rules live in Fishka_Booking_Service; the bot is a thin Telegram UI.
 */

if (!defined('ABSPATH')) {
    exit;
}

define('FISHKA_BOOKING_DIR', __DIR__);
define('FISHKA_BOOKING_VERSION', '0.1.0');

require_once FISHKA_BOOKING_DIR . '/class-schema.php';
require_once FISHKA_BOOKING_DIR . '/class-settings.php';
require_once FISHKA_BOOKING_DIR . '/class-repository.php';
require_once FISHKA_BOOKING_DIR . '/class-service.php';
require_once FISHKA_BOOKING_DIR . '/class-telegram.php';
require_once FISHKA_BOOKING_DIR . '/class-notify.php';
require_once FISHKA_BOOKING_DIR . '/class-seed.php';
require_once FISHKA_BOOKING_DIR . '/class-bot.php';
require_once FISHKA_BOOKING_DIR . '/class-rest.php';
require_once FISHKA_BOOKING_DIR . '/class-admin.php';
require_once FISHKA_BOOKING_DIR . '/class-cli.php';

final class Fishka_Booking
{
    public static function init(): void
    {
        Fishka_Booking_Schema::init();
        Fishka_Booking_Seed::init();
        Fishka_Booking_Notify::init();
        Fishka_Booking_Rest::init();
        Fishka_Booking_Admin::init();
        Fishka_Booking_Cli::init();
    }
}

Fishka_Booking::init();
