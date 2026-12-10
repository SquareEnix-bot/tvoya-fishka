<?php
/**
 * Fishka Events — theme-packaged CPT + schedule API.
 *
 * Timezone: store/read `fishka_start_at` / `fishka_end_at` as local wall times.
 * Site timezone should be Europe/Kyiv (WP Settings → General).
 */

if (!defined('ABSPATH')) {
    exit;
}

define('FISHKA_EVENTS_DIR', __DIR__);
define('FISHKA_EVENTS_VERSION', '0.3.0');

require_once FISHKA_EVENTS_DIR . '/class-roles.php';
require_once FISHKA_EVENTS_DIR . '/class-cpt.php';
require_once FISHKA_EVENTS_DIR . '/class-meta.php';
require_once FISHKA_EVENTS_DIR . '/class-admin.php';
require_once FISHKA_EVENTS_DIR . '/class-query.php';
require_once FISHKA_EVENTS_DIR . '/class-presenter.php';
require_once FISHKA_EVENTS_DIR . '/class-standing-hours.php';
require_once FISHKA_EVENTS_DIR . '/class-booking-hooks.php';
require_once FISHKA_EVENTS_DIR . '/class-seed.php';
require_once FISHKA_EVENTS_DIR . '/class-slugs.php';
require_once FISHKA_EVENTS_DIR . '/calendar/class-rest.php';
require_once FISHKA_EVENTS_DIR . '/club-admin/class-templates.php';
require_once FISHKA_EVENTS_DIR . '/club-admin/class-app.php';
require_once FISHKA_EVENTS_DIR . '/api.php';

final class Fishka_Events
{
    public static function init(): void
    {
        Fishka_Events_Roles::init();
        Fishka_Events_Cpt::init();
        Fishka_Events_Meta::init();
        Fishka_Events_Admin::init();
        Fishka_Events_Standing_Hours::init();
        Fishka_Events_Booking_Hooks::init();
        Fishka_Events_Seed::init();
        Fishka_Events_Slugs::init();
        Fishka_Events_Calendar_Rest::init();
        Fishka_Events_Club_Admin::init();
    }
}

Fishka_Events::init();
