<?php
/**
 * Club Admin role + fishka_event capabilities.
 *
 * Site Administrators keep full WP access and receive event caps explicitly.
 * Club Admin manages events/calendar only (not plugins, themes, users, settings).
 */

if (!defined('ABSPATH')) {
    exit;
}

final class Fishka_Events_Roles
{
    public const ROLE = 'club_admin';

    /** Bump when cap lists change so ensure_roles re-applies. */
    public const CAP_VERSION = 1;

    public const OPTION = 'fishka_events_caps_version';

    public static function init(): void
    {
        add_action('init', [self::class, 'ensure_roles'], 4);
    }

    /**
     * Capability used for Events menu, calendar screen, and REST gate.
     */
    public static function manage_cap(): string
    {
        return 'edit_fishka_events';
    }

    /**
     * @return list<string>
     */
    public static function event_caps(): array
    {
        return [
            'edit_fishka_event',
            'read_fishka_event',
            'delete_fishka_event',
            'edit_fishka_events',
            'edit_others_fishka_events',
            'publish_fishka_events',
            'read_private_fishka_events',
            'delete_fishka_events',
            'delete_private_fishka_events',
            'delete_published_fishka_events',
            'delete_others_fishka_events',
            'edit_private_fishka_events',
            'edit_published_fishka_events',
            'create_fishka_events',
            'manage_fishka_event_tags',
            'edit_fishka_event_tags',
            'delete_fishka_event_tags',
            'assign_fishka_event_tags',
        ];
    }

    public static function ensure_roles(): void
    {
        $version = (int) get_option(self::OPTION, 0);
        $role = get_role(self::ROLE);

        if ($version >= self::CAP_VERSION && $role instanceof WP_Role) {
            self::grant_event_caps(get_role('administrator'));
            return;
        }

        $club_caps = [
            'read' => true,
            'upload_files' => true,
        ];
        foreach (self::event_caps() as $cap) {
            $club_caps[$cap] = true;
        }

        if ($role instanceof WP_Role) {
            foreach ($club_caps as $cap => $grant) {
                if ($grant) {
                    $role->add_cap($cap);
                }
            }
        } else {
            add_role(
                self::ROLE,
                __('Club Admin', 'fishka'),
                $club_caps
            );
        }

        self::grant_event_caps(get_role('administrator'));

        update_option(self::OPTION, self::CAP_VERSION, true);
    }

    private static function grant_event_caps(?WP_Role $role): void
    {
        if (!$role instanceof WP_Role) {
            return;
        }

        foreach (self::event_caps() as $cap) {
            $role->add_cap($cap);
        }
    }
}
