<?php

if (!defined('ABSPATH')) {
    exit;
}

final class Fishka_Events_Presenter
{
    /**
     * @return array<int, string>
     */
    private static function weekdays(): array
    {
        return [
            1 => __('Monday', 'fishka'),
            2 => __('Tuesday', 'fishka'),
            3 => __('Wednesday', 'fishka'),
            4 => __('Thursday', 'fishka'),
            5 => __('Friday', 'fishka'),
            6 => __('Saturday', 'fishka'),
            7 => __('Sunday', 'fishka'),
        ];
    }

    /**
     * @param list<WP_Post> $posts
     * @return array{week_label: string, standing_hours: string, days: list<array<string, mixed>>, week_start: string}
     */
    public static function week_from_posts(array $posts, DateTimeInterface $week_start): array
    {
        $tz = wp_timezone();
        $week_start = self::as_immutable($week_start)->setTimezone($tz)->setTime(0, 0, 0);
        $week_end = $week_start->modify('+6 days');
        $weekdays = self::weekdays();

        $by_day = [];

        foreach ($posts as $post) {
            $start_raw = (string) get_post_meta($post->ID, 'fishka_start_at', true);
            $end_raw = (string) get_post_meta($post->ID, 'fishka_end_at', true);
            $start = self::parse_local($start_raw);
            if (!$start) {
                continue;
            }

            $end = self::parse_local($end_raw) ?: $start;
            $day_key = $start->format('Y-m-d');

            if (!isset($by_day[$day_key])) {
                $by_day[$day_key] = [
                    'weekday' => $weekdays[(int) $start->format('N')] ?? $start->format('l'),
                    'date' => $start->format('d.m'),
                    'start_min' => $start,
                    'end_max' => $end,
                    'events' => [],
                ];
            }

            if ($start < $by_day[$day_key]['start_min']) {
                $by_day[$day_key]['start_min'] = $start;
            }
            if ($end > $by_day[$day_key]['end_max']) {
                $by_day[$day_key]['end_max'] = $end;
            }

            $by_day[$day_key]['events'][] = [
                'sort' => $start->format('H:i:s'),
                'card' => self::event_card($post, $start),
            ];
        }

        ksort($by_day);
        $days = [];
        foreach ($by_day as $day) {
            usort($day['events'], static fn ($a, $b) => strcmp($a['sort'], $b['sort']));
            $days[] = [
                'weekday' => $day['weekday'],
                'date' => $day['date'],
                'hours' => $day['start_min']->format('H:i') . '–' . $day['end_max']->format('H:i'),
                'events' => array_map(static fn ($row) => $row['card'], $day['events']),
            ];
        }

        return [
            'week_label' => self::week_label($week_start, $week_end),
            'standing_hours' => fishka_events_get_standing_hours(),
            'days' => $days,
            'week_start' => $week_start->format('Y-m-d'),
        ];
    }

    /**
     * @return array{label: string, day: string, month: string, time: string, title: string}
     */
    public static function next_event_card(?WP_Post $post): array
    {
        $empty = [
            'label' => __('Next meetup', 'fishka'),
            'day' => '',
            'month' => '',
            'time' => '',
            'title' => '',
        ];

        if (!$post) {
            return $empty;
        }

        $start = self::parse_local((string) get_post_meta($post->ID, 'fishka_start_at', true));
        if (!$start) {
            return $empty;
        }

        $weekdays = self::weekdays();
        $weekday = mb_strtolower($weekdays[(int) $start->format('N')] ?? '', 'UTF-8');
        $month = function_exists('fishka_month_genitive')
            ? fishka_month_genitive((int) $start->format('n'))
            : $start->format('F');

        return [
            'label' => __('Next meetup', 'fishka'),
            'day' => $start->format('d'),
            'month' => trim($month . ' / ' . $weekday, ' /'),
            'time' => $start->format('H:i'),
            'title' => get_the_title($post),
        ];
    }

    /**
     * @return array<string, string>
     */
    public static function event_card(WP_Post $post, ?DateTimeImmutable $start = null): array
    {
        $start = $start ?: self::parse_local((string) get_post_meta($post->ID, 'fishka_start_at', true));
        $signup = (bool) get_post_meta($post->ID, 'fishka_signup_required', true);
        $badge_newcomer = (bool) get_post_meta($post->ID, 'fishka_badge_newcomer', true);
        $badge_no_signup = (bool) get_post_meta($post->ID, 'fishka_badge_no_signup', true);
        $capacity = (int) get_post_meta($post->ID, 'fishka_capacity', true);
        $taken = (int) get_post_meta($post->ID, 'fishka_seats_taken', true);
        $status_note = (string) get_post_meta($post->ID, 'fishka_status_note', true);
        $link_url = (string) get_post_meta($post->ID, 'fishka_link_url', true);
        $link_label = (string) get_post_meta($post->ID, 'fishka_link_label', true);

        // One primary accent string for v1 (matches prototype cards).
        if ($badge_newcomer) {
            $accent = __('For newcomers', 'fishka');
        } elseif ($badge_no_signup || !$signup) {
            $accent = __('No signup', 'fishka');
        } else {
            $accent = '';
        }

        $places = $status_note;
        if ($places === '' && $signup && $capacity > 0) {
            $remaining = max(0, $capacity - $taken);
            $places = $remaining > 0 ? __('Places available', 'fishka') : __('No places left', 'fishka');
        }

        if ($link_label === '') {
            $link_label = $signup ? __('Sign up →', 'fishka') : __('Details →', 'fishka');
        }
        if ($link_url === '') {
            $link_url = '#';
        }

        $text = has_excerpt($post) ? get_the_excerpt($post) : wp_trim_words(wp_strip_all_tags($post->post_content), 24, '…');

        $card = [
            'time' => $start ? $start->format('H:i') : '',
            'tag' => self::primary_tag($post->ID),
            'title' => get_the_title($post),
            'text' => $text,
            'link_label' => $link_label,
            'link_url' => $link_url,
        ];

        if ($accent !== '') {
            $card['accent'] = $accent;
        }
        if ($places !== '') {
            $card['places'] = $places;
        }

        return $card;
    }

    public static function week_label(DateTimeInterface $start, DateTimeInterface $end): string
    {
        $start = self::as_immutable($start);
        $end = self::as_immutable($end);
        $start_day = (int) $start->format('j');
        $end_day = (int) $end->format('j');
        $start_month = (int) $start->format('n');
        $end_month = (int) $end->format('n');

        $month_end = function_exists('fishka_month_genitive')
            ? fishka_month_genitive($end_month)
            : $end->format('F');

        if ($start_month === $end_month) {
            return sprintf('%d–%d %s', $start_day, $end_day, $month_end);
        }

        $month_start = function_exists('fishka_month_genitive')
            ? fishka_month_genitive($start_month)
            : $start->format('F');

        return sprintf('%d %s – %d %s', $start_day, $month_start, $end_day, $month_end);
    }

    public static function parse_local(string $value): ?DateTimeImmutable
    {
        $value = trim($value);
        if ($value === '') {
            return null;
        }

        $dt = DateTimeImmutable::createFromFormat('Y-m-d H:i:s', $value, wp_timezone());
        return $dt instanceof DateTimeImmutable ? $dt : null;
    }

    public static function as_immutable(DateTimeInterface $dt): DateTimeImmutable
    {
        return $dt instanceof DateTimeImmutable
            ? $dt
            : DateTimeImmutable::createFromMutable(
                $dt instanceof DateTime ? $dt : new DateTime($dt->format('c'))
            );
    }

    public static function primary_tag(int $post_id): string
    {
        $terms = get_the_terms($post_id, Fishka_Events_Cpt::TAXONOMY);
        if (!is_array($terms) || $terms === []) {
            return '';
        }

        usort($terms, static fn ($a, $b) => strcasecmp($a->name, $b->name));
        return (string) $terms[0]->name;
    }
}
