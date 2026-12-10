<?php
/**
 * Native Gutenberg blocks registration.
 */

/**
 * Register a dedicated inserter category for Fishka blocks.
 */
add_filter('block_categories_all', 'fishka_register_block_category', 10, 2);

function fishka_register_block_category(array $categories, $block_editor_context): array
{
    return array_merge(
        [
            [
                'slug' => 'fishka',
                'title' => __('Fishka', 'fishka'),
                'icon' => null,
            ],
        ],
        $categories
    );
}

/**
 * Register all compiled blocks from /build.
 */
add_action('init', 'fishka_register_blocks');

function fishka_register_blocks(): void
{
    $build_dir = get_template_directory() . '/build';
    $manifest = $build_dir . '/blocks-manifest.php';

    if (!is_dir($build_dir)) {
        return;
    }

    // Preferred path on modern WordPress (6.8+ / with manifest helpers).
    if (
        file_exists($manifest)
        && function_exists('wp_register_block_types_from_metadata_collection')
    ) {
        wp_register_block_types_from_metadata_collection($build_dir, $manifest);
        return;
    }

    if (
        file_exists($manifest)
        && function_exists('wp_register_block_metadata_collection')
    ) {
        wp_register_block_metadata_collection($build_dir, $manifest);
    }

    // Fallback: register each block folder that contains block.json.
    $block_json_files = glob($build_dir . '/*/block.json') ?: [];

    foreach ($block_json_files as $block_json) {
        register_block_type(dirname($block_json));
    }
}
