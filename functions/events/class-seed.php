<?php

if (!defined('ABSPATH')) {
    exit;
}

final class Fishka_Events_Seed
{
    public static function init(): void
    {
        add_action('admin_menu', [self::class, 'register_tools_page']);
        add_action('admin_post_fishka_import_prototype', [self::class, 'handle_admin_import']);

        if (defined('WP_CLI') && WP_CLI) {
            WP_CLI::add_command('fishka-events-seed', [self::class, 'cli_seed']);
        }
    }

    public static function register_tools_page(): void
    {
        add_submenu_page(
            'edit.php?post_type=' . Fishka_Events_Cpt::POST_TYPE,
            __('Import Prototype', 'fishka'),
            __('Import Prototype', 'fishka'),
            'manage_options',
            'fishka-events-seed',
            [self::class, 'render_tools_page']
        );
    }

    public static function render_tools_page(): void
    {
        if (!current_user_can('manage_options')) {
            return;
        }
        ?>
		<div class="wrap">
			<h1><?= esc_html__('Import prototype week', 'fishka'); ?></h1>
			<p><?= esc_html__('Creates published events from the former seed in blocks/schedule/data.php on the current ISO week (Wed / Fri / Sat / Sun).', 'fishka'); ?></p>
			<p><?= esc_html__('After import the front uses the CPT; the prototype remains a fallback only when there are no published events (or the FISHKA_EVENTS_FORCE_PROTOTYPE constant).', 'fishka'); ?></p>
			<form method="post" action="<?= esc_url(admin_url('admin-post.php')); ?>">
				<input type="hidden" name="action" value="fishka_import_prototype">
				<?php wp_nonce_field('fishka_import_prototype'); ?>
				<?php submit_button(__('Import prototype week', 'fishka')); ?>
			</form>
		</div>
		<?php
    }

    public static function handle_admin_import(): void
    {
        if (!current_user_can('manage_options')) {
            wp_die(esc_html__('Forbidden', 'fishka'));
        }
        check_admin_referer('fishka_import_prototype');

        $result = self::import_prototype_week();
        $redirect = add_query_arg(
            [
                'post_type' => Fishka_Events_Cpt::POST_TYPE,
                'page' => 'fishka-events-seed',
                'imported' => (int) $result['created'],
            ],
            admin_url('edit.php')
        );
        wp_safe_redirect($redirect);
        exit;
    }

    /**
     * WP-CLI: wp fishka events-seed
     *
     * @param array<int, string> $args
     * @param array<string, mixed> $assoc_args
     */
    public static function cli_seed(array $args, array $assoc_args): void
    {
        $result = self::import_prototype_week();
        if (class_exists('WP_CLI')) {
            WP_CLI::success(sprintf('Created %d events (skipped %d).', $result['created'], $result['skipped']));
        }
    }

    /**
     * @return array{created: int, skipped: int}
     */
    public static function import_prototype_week(?DateTimeInterface $week_start = null): array
    {
        $monday = Fishka_Events_Query::resolve_week_start($week_start);
        update_option(Fishka_Events_Standing_Hours::OPTION, Fishka_Events_Standing_Hours::default_text());

        $seed = self::prototype_rows($monday);
        $created = 0;
        $skipped = 0;

        foreach ($seed as $row) {
            $existing = get_posts([
                'post_type' => Fishka_Events_Cpt::POST_TYPE,
                'post_status' => 'any',
                'posts_per_page' => 1,
                'fields' => 'ids',
                'meta_query' => [
                    [
                        'key' => 'fishka_start_at',
                        'value' => $row['start_at'],
                        'compare' => '=',
                    ],
                ],
                // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_meta_query
            ]);

            if ($existing) {
                $skipped++;
                continue;
            }

            $post_id = wp_insert_post([
                'post_type' => Fishka_Events_Cpt::POST_TYPE,
                'post_status' => 'publish',
                'post_title' => $row['title'],
                'post_content' => $row['text'],
                'post_excerpt' => $row['text'],
            ], true);

            if (is_wp_error($post_id) || !$post_id) {
                $skipped++;
                continue;
            }

            update_post_meta($post_id, 'fishka_start_at', $row['start_at']);
            update_post_meta($post_id, 'fishka_end_at', $row['end_at']);
            update_post_meta($post_id, 'fishka_capacity', $row['capacity']);
            update_post_meta($post_id, 'fishka_seats_taken', $row['seats_taken']);
            update_post_meta($post_id, 'fishka_signup_required', $row['signup_required']);
            update_post_meta($post_id, 'fishka_badge_newcomer', $row['badge_newcomer']);
            update_post_meta($post_id, 'fishka_badge_no_signup', $row['badge_no_signup']);
            update_post_meta($post_id, 'fishka_link_url', $row['link_url']);
            update_post_meta($post_id, 'fishka_link_label', $row['link_label']);
            update_post_meta($post_id, 'fishka_status_note', $row['status_note']);

            if ($row['tag'] !== '') {
                wp_set_object_terms($post_id, [$row['tag']], Fishka_Events_Cpt::TAXONOMY, false);
            }

            $created++;
        }

        return compact('created', 'skipped');
    }

    /**
     * Map Aug prototype rows onto weekdays of the given ISO week (Mon-based).
     *
     * Seed content stays in Ukrainian (club copy). Admin chrome uses gettext elsewhere.
     *
     * @return list<array<string, mixed>>
     */
    private static function prototype_rows(DateTimeImmutable $monday): array
    {
        // Offset from Monday: Wed=2, Fri=4, Sat=5, Sun=6.
        $day = static function (int $offset, string $time) use ($monday): string {
            return $monday->modify('+' . $offset . ' days')->format('Y-m-d') . ' ' . $time;
        };

        return [
            [
                'title' => 'Відкрита ігротека',
                'text' => 'Обираємо гру на місці та збираємо компанії.',
                'tag' => 'Ігротека',
                'start_at' => $day(2, '18:15:00'),
                'end_at' => $day(2, '21:00:00'),
                'capacity' => 0,
                'seats_taken' => 0,
                'signup_required' => false,
                'badge_newcomer' => true,
                'badge_no_signup' => false,
                'link_url' => '#',
                'link_label' => 'Детальніше →',
                'status_note' => '',
            ],
            [
                'title' => 'Friday Night Magic',
                'text' => 'Вечір Magic: The Gathering у клубі.',
                'tag' => 'MTG',
                'start_at' => $day(4, '18:30:00'),
                'end_at' => $day(4, '22:00:00'),
                'capacity' => 16,
                'seats_taken' => 4,
                'signup_required' => true,
                'badge_newcomer' => false,
                'badge_no_signup' => false,
                'link_url' => '#',
                'link_label' => 'Записатися →',
                'status_note' => 'Є місця',
            ],
            [
                'title' => 'Вільні столи',
                'text' => 'Можна приходити зі своєю грою або обрати клубну.',
                'tag' => 'Ігротека',
                'start_at' => $day(4, '18:00:00'),
                'end_at' => $day(4, '22:00:00'),
                'capacity' => 0,
                'seats_taken' => 0,
                'signup_required' => false,
                'badge_newcomer' => false,
                'badge_no_signup' => true,
                'link_url' => '#',
                'link_label' => 'Детальніше →',
                'status_note' => '',
            ],
            [
                'title' => 'Знайомство з новими іграми',
                'text' => 'Пояснюємо правила й одразу сідаємо грати.',
                'tag' => 'Настілки',
                'start_at' => $day(5, '15:00:00'),
                'end_at' => $day(5, '21:00:00'),
                'capacity' => 0,
                'seats_taken' => 0,
                'signup_required' => false,
                'badge_newcomer' => true,
                'badge_no_signup' => false,
                'link_url' => '#',
                'link_label' => 'Детальніше →',
                'status_note' => '',
            ],
            [
                'title' => 'Недільна ігротека',
                'text' => 'Спокійний день для великих і маленьких настільних ігор.',
                'tag' => 'Ігротека',
                'start_at' => $day(6, '14:00:00'),
                'end_at' => $day(6, '20:00:00'),
                'capacity' => 0,
                'seats_taken' => 0,
                'signup_required' => false,
                'badge_newcomer' => false,
                'badge_no_signup' => true,
                'link_url' => '#',
                'link_label' => 'Детальніше →',
                'status_note' => '',
            ],
        ];
    }
}
