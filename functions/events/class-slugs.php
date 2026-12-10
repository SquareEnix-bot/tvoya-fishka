<?php
/**
 * Optional WP-CLI: regenerate fishka_event post_name from titles
 * after UK transliteration is active.
 *
 * Usage: wp fishka-events-regenerate-slugs
 *        wp fishka-events-regenerate-slugs --dry-run
 */

if (!defined('ABSPATH')) {
    exit;
}

final class Fishka_Events_Slugs
{
    public static function init(): void
    {
        if (defined('WP_CLI') && WP_CLI) {
            WP_CLI::add_command('fishka-events-regenerate-slugs', [self::class, 'cli_regenerate']);
        }
    }

    /**
     * @param array<int, string> $args
     * @param array<string, mixed> $assoc_args
     */
    public static function cli_regenerate(array $args, array $assoc_args): void
    {
        $dry_run = isset($assoc_args['dry-run']);
        $updated = 0;
        $skipped = 0;

        $ids = get_posts([
            'post_type' => Fishka_Events_Cpt::POST_TYPE,
            'post_status' => 'any',
            'posts_per_page' => -1,
            'fields' => 'ids',
            'orderby' => 'ID',
            'order' => 'ASC',
        ]);

        foreach ($ids as $post_id) {
            $post = get_post($post_id);
            if (!$post instanceof WP_Post) {
                $skipped++;
                continue;
            }

            $desired = sanitize_title($post->post_title);
            if ($desired === '') {
                $skipped++;
                continue;
            }

            $unique = wp_unique_post_slug(
                $desired,
                $post->ID,
                $post->post_status,
                $post->post_type,
                $post->post_parent
            );

            if ($unique === $post->post_name) {
                $skipped++;
                continue;
            }

            if (class_exists('WP_CLI')) {
                WP_CLI::log(sprintf(
                    '#%d «%s»: %s → %s%s',
                    $post->ID,
                    $post->post_title,
                    $post->post_name,
                    $unique,
                    $dry_run ? ' (dry-run)' : ''
                ));
            }

            if (!$dry_run) {
                $result = wp_update_post([
                    'ID' => $post->ID,
                    'post_name' => $unique,
                ], true);

                if (is_wp_error($result)) {
                    if (class_exists('WP_CLI')) {
                        WP_CLI::warning($result->get_error_message());
                    }
                    $skipped++;
                    continue;
                }
            }

            $updated++;
        }

        if (class_exists('WP_CLI')) {
            WP_CLI::success(sprintf(
                '%s %d event slug(s); skipped %d.',
                $dry_run ? 'Would update' : 'Updated',
                $updated,
                $skipped
            ));
        }
    }
}
