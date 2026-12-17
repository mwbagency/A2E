<?php
/**
 * Title: Case study — project details and related work
 * Slug: one-202x/page008_case-study
 * Categories: a2e
 * Post Types: case_study
 * Inserter: no
 * Viewport Width: 1440
 */

defined('ABSPATH') || exit;

$archive_url = get_post_type_archive_link('case_study') ?: home_url('/case-studies/');
get_template_part('pattern-layouts/article-header', null, [
    'archive_url' => $archive_url,
    'back_label' => __('< All Case Studies', 'one-base-theme'),
    'taxonomy' => 'case_study_category',
]);
get_template_part('pattern-layouts/article-body', null, [
    'post_type' => 'case_study',
    'archive_url' => $archive_url,
    'archive_label' => __('See all case studies', 'one-base-theme'),
    'related_title' => __('Related case studies', 'one-base-theme'),
]);
