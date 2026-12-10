<?php

if (!defined('ABSPATH')) {
    exit;
}

final class Fishka_Events_Query
{
    public static function resolve_week_start(?DateTimeInterface $week_start = null): DateTimeImmutable
    {
        $tz = wp_timezone();

        if ($week_start === null) {
            $week_start = new DateTimeImmutable('now', $tz);
        } else {
            $week_start = Fishka_Events_Presenter::as_immutable($week_start)->setTimezone($tz);
        }

        // ISO week: Monday.
        $dow = (int) $week_start->format('N');
        if ($dow !== 1) {
            $week_start = $week_start->modify('-' . ($dow - 1) . ' days');
        }

        return $week_start->setTime(0, 0, 0);
    }

    /**
     * @return list<WP_Post>
     */
    public static function posts_for_week(DateTimeInterface $week_start): array
    {
        $start = self::resolve_week_start($week_start);
        $end = $start->modify('+6 days')->setTime(23, 59, 59);

        $query = new WP_Query([
            'post_type' => Fishka_Events_Cpt::POST_TYPE,
            'post_status' => 'publish',
            'posts_per_page' => -1,
            'orderby' => 'meta_value',
            'order' => 'ASC',
            'meta_key' => 'fishka_start_at',
            'meta_type' => 'DATETIME',
            'meta_query' => [
                [
                    'key' => 'fishka_start_at',
                    'value' => [
                        $start->format('Y-m-d H:i:s'),
                        $end->format('Y-m-d H:i:s'),
                    ],
                    'compare' => 'BETWEEN',
                    'type' => 'DATETIME',
                ],
            ],
            'no_found_rows' => true,
        ]);

        return $query->posts;
    }

    public static function next_upcoming_post(): ?WP_Post
    {
        $now = new DateTimeImmutable('now', wp_timezone());

        $query = new WP_Query([
            'post_type' => Fishka_Events_Cpt::POST_TYPE,
            'post_status' => 'publish',
            'posts_per_page' => 1,
            'orderby' => 'meta_value',
            'order' => 'ASC',
            'meta_key' => 'fishka_start_at',
            'meta_type' => 'DATETIME',
            'meta_query' => [
                [
                    'key' => 'fishka_start_at',
                    'value' => $now->format('Y-m-d H:i:s'),
                    'compare' => '>=',
                    'type' => 'DATETIME',
                ],
            ],
            'no_found_rows' => true,
        ]);

        return $query->posts[0] ?? null;
    }

    public static function has_any_published(): bool
    {
        $query = new WP_Query([
            'post_type' => Fishka_Events_Cpt::POST_TYPE,
            'post_status' => 'publish',
            'posts_per_page' => 1,
            'fields' => 'ids',
            'no_found_rows' => true,
        ]);

        return $query->have_posts();
    }

    /**
     * Earliest published event start, or null when none.
     */
    public static function earliest_start_at(): ?DateTimeImmutable
    {
        return self::boundary_start_at('ASC');
    }

    /**
     * Latest published event start, or null when none.
     */
    public static function latest_start_at(): ?DateTimeImmutable
    {
        return self::boundary_start_at('DESC');
    }

    /**
     * Whether any published event starts before the given instant.
     */
    public static function has_events_before(DateTimeInterface $before): bool
    {
        $before = Fishka_Events_Presenter::as_immutable($before)->setTimezone(wp_timezone());

        $query = new WP_Query([
            'post_type' => Fishka_Events_Cpt::POST_TYPE,
            'post_status' => 'publish',
            'posts_per_page' => 1,
            'fields' => 'ids',
            'orderby' => 'meta_value',
            'order' => 'DESC',
            'meta_key' => 'fishka_start_at',
            'meta_type' => 'DATETIME',
            'meta_query' => [
                [
                    'key' => 'fishka_start_at',
                    'value' => $before->format('Y-m-d H:i:s'),
                    'compare' => '<',
                    'type' => 'DATETIME',
                ],
            ],
            'no_found_rows' => true,
        ]);

        return $query->have_posts();
    }

    /**
     * Whether any published event starts after the given instant.
     */
    public static function has_events_after(DateTimeInterface $after): bool
    {
        $after = Fishka_Events_Presenter::as_immutable($after)->setTimezone(wp_timezone());

        $query = new WP_Query([
            'post_type' => Fishka_Events_Cpt::POST_TYPE,
            'post_status' => 'publish',
            'posts_per_page' => 1,
            'fields' => 'ids',
            'orderby' => 'meta_value',
            'order' => 'ASC',
            'meta_key' => 'fishka_start_at',
            'meta_type' => 'DATETIME',
            'meta_query' => [
                [
                    'key' => 'fishka_start_at',
                    'value' => $after->format('Y-m-d H:i:s'),
                    'compare' => '>',
                    'type' => 'DATETIME',
                ],
            ],
            'no_found_rows' => true,
        ]);

        return $query->have_posts();
    }

    private static function boundary_start_at(string $order): ?DateTimeImmutable
    {
        $order = strtoupper($order) === 'DESC' ? 'DESC' : 'ASC';

        $query = new WP_Query([
            'post_type' => Fishka_Events_Cpt::POST_TYPE,
            'post_status' => 'publish',
            'posts_per_page' => 1,
            'orderby' => 'meta_value',
            'order' => $order,
            'meta_key' => 'fishka_start_at',
            'meta_type' => 'DATETIME',
            'no_found_rows' => true,
        ]);

        $post = $query->posts[0] ?? null;
        if (!$post instanceof WP_Post) {
            return null;
        }

        return Fishka_Events_Presenter::parse_local(
            (string) get_post_meta($post->ID, 'fishka_start_at', true)
        );
    }
}
