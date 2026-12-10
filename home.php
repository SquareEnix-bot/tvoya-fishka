<?php
get_header();

$page_for_posts_id = (int) get_option('page_for_posts');

if ($page_for_posts_id) {
    $content = get_post_field('post_content', $page_for_posts_id);

    if (!empty($content)) {
        echo apply_filters('the_content', $content);
    }
}

get_footer();