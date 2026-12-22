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
        }

        // Both the catalogue and the related products section use editable lists of links.
        $catalogue = $listing ? $page->ID : $page->post_parent;
        foreach (get_pages(['parent' => $catalogue, 'hierarchical' => false]) as $product) {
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

        return preg_replace_callback(
            '~^(\s*<li\b[^>]*>)\s*(<a\b[^>]*>)(.*?)</a>\s*[:,]?\s*([^<]*)(</li>\s*)$~is',
            function (array $parts) use ($product): string {
                [$image, $price] = $this->card_details($product);
                return $parts[1] . $parts[2] . $image . $this->card_pricing(trim($parts[4]), $price)
                    . '<span class="a2e-product-name">' . $parts[3]
                    . '</span><span class="a2e-product-action">' . esc_html__('View details', 'one-base-theme')
                    . '</span></a>' . $parts[5];
            },
            $html
        ) ?? $html;
    }

    /** Keep the price pill short. Only carry over qualifiers that belong to the displayed price. */
    private function card_pricing(string $override, string $price): string
    {
        $label = $override !== '' ? $override : $price;
        if ($label === '') {
            return '';
        }

        $terms = '';
        $pattern = '/^(£[0-9]+(?:,[0-9]{3})*(?:\.[0-9]+)?|price on application)(?:,? (plus VAT))?(?:[.,] (.+)|\.?)$/iu';
        if (preg_match($pattern, $label, $parts)) {
            $label = $parts[1];
            // Only a bare, matching price can inherit the linked page's qualifiers.
            if ($override === $label && preg_match($pattern, $price, $source)
                && strcasecmp($label, $source[1]) === 0) {
                $parts = $source;
            }
            if (!empty($parts[2])) {
                $terms .= '<span>' . esc_html($parts[2]) . '</span>';
            }
            if (!empty($parts[3])) {
                $terms .= '<span class="a2e-product-terms">' . esc_html($parts[3]) . '</span>';
            }
        }

        return '<span class="a2e-product-pricing"><span class="a2e-product-note">' . esc_html($label)
            . '</span>' . $terms . '</span>';
    }

    /** Reuse the product's own editable image and price on related cards. */
    private function card_details(\WP_Post $product): array
    {
        $image = get_the_post_thumbnail($product, 'medium_large', ['alt' => '']);
        $price = '';
        foreach (parse_blocks($product->post_content) as $block) {
            if ($block['blockName'] !== 'core/media-text') {
                continue;
            }
            // Older layouts place the equipment photo in the first media/text section.
            $hero = in_array('a2e-product-hero', explode(' ', $block['attrs']['className'] ?? ''), true);
            if (($hero || !$image) && !empty($block['attrs']['mediaId'])) {
                $image = wp_get_attachment_image($block['attrs']['mediaId'], 'medium_large', false, ['alt' => '']) ?: $image;
            }
            if ($hero) {
                foreach ($block['innerBlocks'] as $child) {
                    if ($child['blockName'] !== 'core/paragraph') {
                        continue;
                    }
                    $text = trim(wp_strip_all_tags($child['innerHTML']));
                    if (preg_match('/^Price:\s*(.+)$/i', $text, $match)) {
                        $price = $match[1];
                        break;
                    }
                }
            }
            break;
        }
        return [$image, $price];
    }
}
