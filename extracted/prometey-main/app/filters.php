<?php

/**
 * Theme filters.
 */

namespace App;

/**
 * Add "… Continued" to the excerpt.
 *
 * @return string
 */
add_filter('excerpt_more', function () {
    return sprintf(' &hellip; <a href="%s">%s</a>', get_permalink(), __('Continued', 'sage'));
});

/**
 * Drop the per-post comments RSS link WordPress prints in <head>.
 *
 * The blog has no comments block at all, so the «Лента комментариев к …»
 * alternate link only advertises something the site does not offer. This is
 * the single remaining trace of comments on a post page.
 *
 * @return bool
 */
add_filter('feed_links_show_comments_feed', '__return_false');
