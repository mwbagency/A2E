<?php
/**
 * Title: Blog post header
 * Slug: one-202x/hero005_post-header
 * Categories: a2e
 * Description: The current post’s categories, title, publication date, reading time and social share links.
 * Keywords: blog, post, article, header, sharing
 * Viewport Width: 1440
 */

defined('ABSPATH') || exit;

get_template_part('pattern-layouts/article-header', null, [
    'archive_url' => home_url('/knowledge-hub/news/'),
    'back_label' => __('< All News & Updates', 'one-base-theme'),
    'taxonomy' => 'category',
]);
