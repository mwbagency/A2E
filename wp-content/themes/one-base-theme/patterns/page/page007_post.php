<?php
/**
 * Title: Post — article and related news
 * Slug: one-202x/page007_post
 * Categories: a2e
 * Description: Editable post content, the author's profile and share links, followed by four recent posts excluding the current article.
 * Post Types: post
 * Inserter: no
 * Viewport Width: 1440
 */

defined('ABSPATH') || exit;

get_template_part('pattern-layouts/article-body', null, [
    'post_type' => 'post',
    'archive_url' => home_url('/knowledge-hub/news/'),
    'archive_label' => __('See all news & updates', 'one-base-theme'),
    'related_title' => __('Related news and updates', 'one-base-theme'),
]);
