<?php

declare(strict_types=1);

namespace One202x\Theme;

use One202x\Platform\Acf\Groups\CategoryColourFields;
use WP_Block;
use WP_HTML_Tag_Processor;
use WP_Term;

defined('ABSPATH') || exit;

final class CategoryColours
{
    public function register_hooks(): void
    {
        foreach (['core/post-terms', 'core/categories', 'core/tag-cloud'] as $block) {
            add_filter('render_block_' . $block, [$this, 'term_list'], 10, 3);
        }
        foreach (['core/term-name', 'core/query-title'] as $block) {
            add_filter('render_block_' . $block, [$this, 'term_heading'], 10, 3);
        }
        foreach (['core/navigation-link', 'core/navigation-submenu'] as $block) {
            add_filter('render_block_' . $block, [$this, 'navigation_item'], 10, 3);
        }
    }

    private static function supports(string $taxonomy): bool
    {
        return class_exists(CategoryColourFields::class) && in_array($taxonomy, CategoryColourFields::TAXONOMIES, true);
    }

    /** Resolve the term once for cards, filters and native block markup alike. */
    public static function variables(WP_Term $term): string
    {
        if (!self::supports($term->taxonomy)) {
            return '';
        }
        $saved = get_term_meta($term->term_id, CategoryColourFields::META_KEY, true);
        $colour = is_string($saved) ? sanitize_hex_color($saved) : null;
        static $palette;
        $palette ??= array_column((array) wp_get_global_settings(['color', 'palette', 'theme']), 'color', 'slug');
        $dark = sanitize_hex_color($palette['contrast'] ?? '') ?: '#000000';
        if (!$colour) {
            // Preserve the original course palette as defaults for existing categories.
            $preset = $term->taxonomy === 'course_category' ? match ($term->slug) {
                'safety-safeguarding', 'safety-and-safeguarding' => 'yellow',
                'first-aid', 'first-aid-emergency-care', 'first-aid-and-emergency-care' => 'accent',
                default => 'green',
            } : 'contrast';
            $colour = sanitize_hex_color($palette[$preset] ?? '') ?: $dark;
        }
        $lightness = self::luminance($colour);
        $dark_lightness = self::luminance($dark);
        $contrast = (max($lightness, $dark_lightness) + 0.05) / (min($lightness, $dark_lightness) + 0.05);
        $ink = $contrast >= 4.5 ? $dark : (1.05 / ($lightness + 0.05) >= 4.5 ? '#ffffff' : '#000000');
        return "--a2e-category-colour:$colour;--a2e-category-ink:$ink";
    }

    private static function luminance(string $hex): float
    {
        $rgb = str_split(substr($hex, 1), strlen($hex) === 4 ? 1 : 2);
        $linear = array_map(static function (string $channel): float {
            $v = hexdec(strlen($channel) === 1 ? $channel . $channel : $channel) / 255;
            return $v <= 0.04045 ? $v / 12.92 : (($v + 0.055) / 1.055) ** 2.4;
        }, $rgb);
        return 0.2126 * $linear[0] + 0.7152 * $linear[1] + 0.0722 * $linear[2];
    }

    public static function attributes(string $variables): string
    {
        return $variables === '' ? '' : ' data-a2e-category-colour style="' . esc_attr($variables) . '"';
    }

    private static function mark(WP_HTML_Tag_Processor $tags, WP_Term $term): void
    {
        $style = rtrim((string) $tags->get_attribute('style'), "; ");
        $tags->set_attribute('style', ($style === '' ? '' : $style . ';') . self::variables($term));
        $tags->set_attribute('data-a2e-category-colour', true);
    }

    public function term_list(string $html, array $parsed, WP_Block $block): string
    {
        $taxonomy = $block->attributes['term'] ?? $block->attributes['taxonomy'] ?? '';
        if ($html === '' || !self::supports($taxonomy)) {
            return $html;
        }
        $terms = $block->name === 'core/post-terms'
            ? get_the_terms($block->context['postId'] ?? 0, $taxonomy)
            : get_terms(['taxonomy' => $taxonomy, 'hide_empty' => false]);
        if (!is_array($terms) || !$terms) {
            return $html;
        }
        $dropdown = !empty($block->attributes['displayAsDropdown']);
        $by_value = [];
        foreach ($terms as $term) {
            $key = $dropdown ? $term->slug : get_term_link($term);
            if (is_string($key)) {
                $by_value[$key] = $term;
            }
        }
        $tags = new WP_HTML_Tag_Processor($html);
        while ($tags->next_tag($dropdown ? 'OPTION' : 'A')) {
            $value = $tags->get_attribute($dropdown ? 'value' : 'href');
            if (is_string($value) && isset($by_value[$value])) {
                self::mark($tags, $by_value[$value]);
            }
        }
        return $tags->get_updated_html();
    }

    public function term_heading(string $html, array $parsed, WP_Block $block): string
    {
        $term = isset($block->context['termId'], $block->context['taxonomy'])
            ? get_term($block->context['termId'], $block->context['taxonomy'])
            : get_queried_object();
        if ($html === '' || !$term instanceof WP_Term || !self::supports($term->taxonomy)) {
            return $html;
        }
        $tags = new WP_HTML_Tag_Processor($html);
        if ($tags->next_tag()) {
            self::mark($tags, $term);
        }
        return $tags->get_updated_html();
    }

    public function navigation_item(string $html, array $parsed, WP_Block $block): string
    {
        $attrs = $block->attributes;
        if (($attrs['kind'] ?? '') !== 'taxonomy' || !self::supports($attrs['type'] ?? '') || empty($attrs['id'])) {
            return $html;
        }
        $term = get_term((int) $attrs['id'], $attrs['type']);
        $tags = new WP_HTML_Tag_Processor($html);
        if ($term instanceof WP_Term && $tags->next_tag(['class_name' => 'wp-block-navigation-item__content'])) {
            self::mark($tags, $term);
        }
        return $tags->get_updated_html();
    }
}
