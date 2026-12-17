<?php
/**
 * Title: Page not found
 * Slug: one-202x/404
 * Inserter: no
 */

defined('ABSPATH') || exit;

get_template_part('pattern-layouts/centred-intro', null, [
    'root_attributes' => ['className' => 'one-202x-pattern-cont009_centred-intro', 'layout' => ['type' => 'default']],
    'root_class' => 'wp-block-group one-202x-pattern-cont009_centred-intro',
    'eyebrow' => __('Error 404', 'one-base-theme'),
    'heading_level' => 1,
    'heading' => __('Page not found', 'one-base-theme'),
    'description' => __('The link you followed may be broken, or the page may have been removed.', 'one-base-theme'),
    'buttons' => [[
        'className' => 'a2e-button',
        'showIcon' => false,
        'iconPosition' => 'right',
        'text' => __('Go back home', 'one-base-theme'),
        'url' => home_url('/'),
    ]],
]);
