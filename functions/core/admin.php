<?php
// Admin UI tweaks

// Custom wp-login logo
function theme_login_logo()
{ ?>
    <style type="text/css">
        #login h1 a,
        .login h1 a {
            background-image: url(<?php echo esc_url(get_stylesheet_directory_uri() . '/img/demo-content/logo.svg'); ?>);
            background-size: contain;
            height: 71px;
            width: 308px;
            background-repeat: no-repeat;
            padding-bottom: 0;
            margin-bottom: 20px;
        }
    </style>
<?php }
// add_action('login_enqueue_scripts', 'theme_login_logo');

function theme_login_logo_url()
{
    return home_url('/');
}
// add_filter('login_headerurl', 'theme_login_logo_url');

// Slug column in posts/pages list
function theme_add_slug_column($columns)
{
    $columns['slug'] = __('Slug', 'fishka');
    return $columns;
}
add_filter('manage_posts_columns', 'theme_add_slug_column');
add_filter('manage_pages_columns', 'theme_add_slug_column');

function theme_show_slug_column($column, $post_id)
{
    if ($column === 'slug') {
        $post = get_post($post_id);
        if ($post) {
            echo esc_html($post->post_name);
        }
    }
}
add_action('manage_posts_custom_column', 'theme_show_slug_column', 10, 2);
add_action('manage_pages_custom_column', 'theme_show_slug_column', 10, 2);

add_action('admin_head-edit.php', 'fishka_admin_columns_styles');

function fishka_admin_columns_styles(): void
{
    ?>
    <style>
        .fixed .column-slug {
            width: unset;
        }
    </style>
    <?php
}

// Optional: disable Gutenberg for specific post types
function theme_disable_gutenberg_for_post_types($use_block_editor, $post_type)
{
    $post_types = array('destinations', 'tour');

    if (in_array($post_type, $post_types, true)) {
        return false;
    }

    return $use_block_editor;
}
// add_filter('use_block_editor_for_post_type', 'theme_disable_gutenberg_for_post_types', 999, 2);