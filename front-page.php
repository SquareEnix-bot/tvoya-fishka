<?php
/**
 * Front page — renders Gutenberg homepage blocks.
 * If the static front page already has content, use it; otherwise show prototype blocks.
 */

get_header();

$homepage_blocks = '<!-- wp:fishka/hero /-->'
	. '<!-- wp:fishka/schedule /-->'
	. '<!-- wp:fishka/newcomers /-->'
	. '<!-- wp:fishka/about /-->'
	. '<!-- wp:fishka/contacts /-->';

if (have_posts()) {
	while (have_posts()) {
		the_post();
		$content = trim(get_the_content(null, false));

		if ($content !== '') {
			the_content();
		} else {
			echo do_blocks($homepage_blocks); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
		}
	}
} else {
	echo do_blocks($homepage_blocks); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
}

get_footer();
