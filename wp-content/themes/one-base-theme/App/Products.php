<?php

namespace One202x\Theme;

defined('ABSPATH') || exit;

/** Present the existing editable Products page and its immediate children. */
final class Products
{
    private array $children = [];

    public function register_hooks(): void
    {
        add_action('wp', [$this, 'select_layout']);
    }

    public function select_layout(): void
    {
        $page = get_queried_object();
        if (!is_page() || !$page instanceof \WP_Post) {
            return;
        }

        $listing = is_page('products') && !$page->post_parent;
        if (!$listing && (!$page->post_parent || get_page_uri($page->post_parent) !== 'products')) {
            return;
        }

        add_filter('render_block_data', static function (array $block) use ($listing): array {
            if ($block['blockName'] === 'core/post-content') {
                $block['attrs']['className'] = trim(($block['attrs']['className'] ?? '')
                    . ' one-202x-pattern-page_products ' . ($listing ? 'a2e-products' : 'a2e-product'));
            }
            return $block;
        });

        if (!$listing) {
            add_filter('render_block_core/post-content', static function (string $html) use ($page): string {
                return sprintf(
                    '<nav class="alignfull a2e-product-trail" aria-label="%s"><a href="%s">%s</a> / <a href="%s">%s</a> / %s</nav>',
                    esc_attr__('Breadcrumb', 'one-base-theme'),
                    esc_url(home_url('/')),
                    esc_html__('Home', 'one-base-theme'),
                    esc_url(get_permalink($page->post_parent)),
                    esc_html(get_the_title($page->post_parent)),
                    esc_html(get_the_title($page))
                ) . $html;
            });
            return;
        }

        foreach (get_pages(['parent' => $page->ID, 'hierarchical' => false]) as $product) {
            $this->children[get_permalink($product)] = $product;
        }
        add_filter('render_block_core/list-item', [$this, 'product_item']);
    }

    /** Keep the original anchor, label and accompanying copy. Leave other lists intact. */
    public function product_item(string $html): string
    {
        $tags = new \WP_HTML_Tag_Processor($html);
        if (!$tags->next_tag('A')) {
            return $html;
        }
        $product = $this->children[(string) $tags->get_attribute('href')] ?? null;
        if (!$product || post_password_required($product) || $tags->next_tag('A')) {
            return $html;
        }

        // The first media/text section holds the equipment photo, unlike the contextual banner.
        $image = get_the_post_thumbnail($product, 'medium_large', ['alt' => '']);
        foreach ($image ? [] : parse_blocks($product->post_content) as $block) {
            if ($block['blockName'] === 'core/media-text' && !empty($block['attrs']['mediaId'])) {
                $image = wp_get_attachment_image($block['attrs']['mediaId'], 'medium_large', false, ['alt' => '']) ?: $image;
                break;
            }
        }

        return preg_replace_callback(
            '~^(\s*<li\b[^>]*>)\s*(<a\b[^>]*>)(.*?)</a>\s*:?\s*([^<]*)(</li>\s*)$~is',
            static function (array $parts) use ($image): string {
                return $parts[1] . $parts[2] . $image . '<span class="a2e-product-note">' . $parts[4]
                    . '</span><span class="a2e-product-name">' . $parts[3]
                    . '</span><span class="a2e-product-action">' . esc_html__('View details', 'one-base-theme')
                    . ' →</span></a>' . $parts[5];
            },
            $html
        ) ?? $html;
    }
}
