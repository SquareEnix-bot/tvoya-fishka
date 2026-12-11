<?php
/**
 * Named form blueprints for club-admin create flow.
 * Prefill only — never materialize dated fishka_event posts.
 */

if (!defined('ABSPATH')) {
    exit;
}

final class Fishka_Events_Templates
{
    public const OPTION = 'fishka_event_form_templates';

    /**
     * @return list<array<string, mixed>>
     */
    public static function all(): array
    {
        $raw = get_option(self::OPTION, []);
        if (!is_array($raw)) {
            return [];
        }

        $out = [];
        foreach ($raw as $row) {
            if (!is_array($row) || empty($row['id']) || empty($row['name'])) {
                continue;
            }
            $out[] = self::normalize($row);
        }

        usort(
            $out,
            static function (array $a, array $b): int {
                return strcasecmp((string) $a['name'], (string) $b['name']);
            }
        );

        return $out;
    }

    /**
     * @return array<string, mixed>|null
     */
    public static function get(string $id): ?array
    {
        $id = sanitize_key($id);
        if ($id === '') {
            return null;
        }

        foreach (self::all() as $row) {
            if (($row['id'] ?? '') === $id) {
                return $row;
            }
        }

        return null;
    }

    /**
     * @param array<string, mixed> $input
     * @return array<string, mixed>|WP_Error
     */
    public static function save(array $input)
    {
        $name = isset($input['name']) ? sanitize_text_field((string) $input['name']) : '';
        if ($name === '') {
            return new WP_Error('fishka_template_name', __('Template name is required.', 'fishka'), ['status' => 400]);
        }

        $id = isset($input['id']) ? sanitize_key((string) $input['id']) : '';
        if ($id === '') {
            $id = 'tpl_' . wp_generate_password(10, false, false);
        }

        $fields = self::sanitize_fields(is_array($input['fields'] ?? null) ? $input['fields'] : $input);
        $row = [
            'id' => $id,
            'name' => $name,
            'fields' => $fields,
            'updated_at' => gmdate('c'),
        ];

        $all = self::all_raw();
        $found = false;
        foreach ($all as $i => $existing) {
            if (!is_array($existing)) {
                continue;
            }
            if (sanitize_key((string) ($existing['id'] ?? '')) === $id) {
                $all[$i] = $row;
                $found = true;
                break;
            }
        }
        if (!$found) {
            $all[] = $row;
        }

        update_option(self::OPTION, array_values($all), false);

        return self::normalize($row);
    }

    public static function delete(string $id): bool
    {
        $id = sanitize_key($id);
        if ($id === '') {
            return false;
        }

        $all = self::all_raw();
        $next = [];
        $deleted = false;
        foreach ($all as $row) {
            if (!is_array($row)) {
                continue;
            }
            if (sanitize_key((string) ($row['id'] ?? '')) === $id) {
                $deleted = true;
                continue;
            }
            $next[] = $row;
        }

        if (!$deleted) {
            return false;
        }

        update_option(self::OPTION, array_values($next), false);

        return true;
    }

    /**
     * @return list<mixed>
     */
    private static function all_raw(): array
    {
        $raw = get_option(self::OPTION, []);
        return is_array($raw) ? $raw : [];
    }

    /**
     * @param array<string, mixed> $row
     * @return array<string, mixed>
     */
    private static function normalize(array $row): array
    {
        $fields = self::sanitize_fields(is_array($row['fields'] ?? null) ? $row['fields'] : $row);

        return [
            'id' => sanitize_key((string) ($row['id'] ?? '')),
            'name' => sanitize_text_field((string) ($row['name'] ?? '')),
            'fields' => $fields,
            'updated_at' => isset($row['updated_at']) ? sanitize_text_field((string) $row['updated_at']) : '',
        ];
    }

    /**
     * @param array<string, mixed> $fields
     * @return array<string, mixed>
     */
    private static function sanitize_fields(array $fields): array
    {
        $tag_ids = [];
        if (!empty($fields['tag_ids']) && is_array($fields['tag_ids'])) {
            foreach ($fields['tag_ids'] as $id) {
                $tag_ids[] = absint($id);
            }
            $tag_ids = array_values(array_filter($tag_ids));
        } elseif (!empty($fields['tag_id'])) {
            $tag_ids[] = absint($fields['tag_id']);
        }

        $duration = isset($fields['duration_minutes']) ? absint($fields['duration_minutes']) : 120;
        if ($duration < 15) {
            $duration = 120;
        }

        $signup = !empty($fields['signup_required']);
        $badge_newcomer = !empty($fields['badge_newcomer']);
        $badge_no_signup = !empty($fields['badge_no_signup']);
        if (!$signup && !$badge_newcomer && !$badge_no_signup) {
            $badge_no_signup = true;
        }

        $raw_content = '';
        if (array_key_exists('content', $fields)) {
            $raw_content = (string) $fields['content'];
        } elseif (array_key_exists('description', $fields)) {
            $raw_content = (string) $fields['description'];
        }

        return [
            'title' => isset($fields['title']) ? sanitize_text_field((string) $fields['title']) : '',
            'content' => wp_kses_post($raw_content),
            'tag_ids' => $tag_ids,
            'status' => in_array(($fields['status'] ?? ''), ['publish', 'draft'], true)
                ? (string) $fields['status']
                : 'publish',
            'duration_minutes' => $duration,
            'capacity' => isset($fields['capacity']) ? absint($fields['capacity']) : 0,
            'seats_taken' => isset($fields['seats_taken']) ? absint($fields['seats_taken']) : 0,
            'signup_required' => $signup,
            'badge_newcomer' => $badge_newcomer,
            'badge_no_signup' => $badge_no_signup,
            'link_url' => isset($fields['link_url']) ? esc_url_raw((string) $fields['link_url']) : '',
            'link_label' => isset($fields['link_label']) ? sanitize_text_field((string) $fields['link_label']) : '',
            'status_note' => isset($fields['status_note']) ? sanitize_text_field((string) $fields['status_note']) : '',
        ];
    }
}
