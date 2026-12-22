<?php

namespace One202x\Theme;

defined('ABSPATH') || exit;

/**
 * Registers custom blocks from each block directory's block.json metadata file.
 * Also provides block-tree helpers used by query features and a targeted fix for
 * the nested mobile Navigation's interaction state.
 */
final class Blocks
{
    /**
     * Find a component in this layout, including published synced patterns.
     * Nested queries own their components; repeated pattern references cannot loop.
     *
     * @param array<array<string, mixed>> $blocks
     * @param array<int, true> $seen_refs
     */
    public static function contains(array $blocks, string $name, array $seen_refs = []): bool
    {
        // Use this when the caller only needs to know whether a component is present.
        return self::find($blocks, $name, $seen_refs) !== [];
    }

    /** Return matching blocks in this query, including synced patterns. */
    public static function find(array $blocks, string $name, array $seen_refs = []): array
    {
        $matches = [];
        foreach ($blocks as $block) {
            $block_name = $block['blockName'] ?? '';
            if ($block_name === $name) {
                $matches[] = $block;
                continue;
            }
            if ($block_name === 'core/query') {
                // Do not let a nested query's cards or filters affect the surrounding query.
                continue;
            }
            if ($block_name === 'core/block') {
                // A synced pattern stores a reference to a wp_block post rather than
                // embedding its children here. Resolve it once per traversal branch.
                $reference = (int) ($block['attrs']['ref'] ?? 0);
                if ($reference <= 0 || isset($seen_refs[$reference])) {
                    continue;
                }
                $pattern = get_post($reference);
                // Unpublished/password-protected pattern content must not enable features.
                if (!$pattern || $pattern->post_type !== 'wp_block'
                    || $pattern->post_status !== 'publish' || $pattern->post_password !== '') {
                    continue;
                }
                $seen_refs[$reference] = true;
                $matches = array_merge($matches, self::find(parse_blocks($pattern->post_content), $name, $seen_refs));
            } else {
                $matches = array_merge($matches, self::find($block['innerBlocks'] ?? [], $name, $seen_refs));
            }
        }

        return $matches;
    }

    public function register_hooks(): void
    {
        // Metadata registration happens on init, before WordPress renders page content.
        add_action('init', [$this, 'register']);
        add_filter('render_block_core/post-title', [$this, 'course_hero_title'], 10, 2);
        add_filter('render_block_core/post-content', [$this, 'course_navigation'], 10, 2);
        add_filter('render_block_core/group', [$this, 'course_panel_labels'], 10, 2);
        add_filter('block_bindings_source_value', [$this, 'course_enquiry_price'], 10, 4);
        add_filter('block_bindings_source_value', [$this, 'service_hero_summary'], 10, 4);
        add_filter('render_block_core/group', [$this, 'service_hero_links'], 10, 2);
        add_filter('render_block_core/group', [$this, 'article_author'], 10, 2);
        add_filter('block_core_navigation_render_inner_blocks', [$this, 'linked_dropdown_context'], 20);
        add_filter('render_block_core/navigation', [$this, 'linked_dropdown_interactivity'], 20);
        add_filter(
            'render_block_core/navigation',
            [$this, 'isolate_mobile_navigation_context'],
            10,
            2
        );
    }

    /** The import account is not an editorial credit. Keep guest credits in the article itself. */
    public function article_author(string $content, array $block): string
    {
        if (($block['attrs']['className'] ?? '') !== 'a2e-post-article__author' || !is_singular('post')) {
            return $content;
        }

        $author_id = (int) get_post_field('post_author', get_queried_object_id());
        $name = trim((string) get_the_author_meta('display_name', $author_id));
        return $name === '' || strcasecmp($name, 'developer') === 0 ? '' : $content;
    }

    /** Break after a course acronym only when the title includes its expansion. */
    public function course_hero_title(string $content, array $block): string
    {
        if (($block['attrs']['className'] ?? '') !== 'a2e-course-hero__title' || !is_singular('course')) {
            return $content;
        }

        return preg_replace('~(<h1\b[^>]*>[A-Z][A-Z0-9-]+)(?= \()~', '$1<br aria-hidden="true">', $content, 1) ?? $content;
    }

    /** Earlier course panels repeated the hero category above every answer. Keep distinct editorial labels. */
    public function course_panel_labels(string $content, array $block): string
    {
        if (($block['attrs']['className'] ?? '') !== 'one-202x-pattern-show007_course-details'
            || !is_singular('course') || !str_contains($content, 'is-style-eyebrow')) {
            return $content;
        }

        $terms = get_the_terms(get_queried_object_id(), 'course_category');
        if (!is_array($terms)) {
            return $content;
        }

        $names = array_map('wp_specialchars_decode', wp_list_pluck($terms, 'name'));
        return preg_replace_callback(
            '~<p class="is-style-eyebrow(?: [^"]*)?">([^<]+)</p>~',
            static fn (array $label): string => in_array(wp_specialchars_decode(trim($label[1])), $names, true)
                ? '' : $label[0],
            $content
        ) ?? $content;
    }

    /** Follow the order of the actual section anchors in this course's editable content. */
    public function course_navigation(string $content, array $block): string
    {
        if (($block['attrs']['className'] ?? '') !== 'a2e-course-sections' || !is_singular('course')) {
            return $content;
        }

        $labels = [
            'overview' => __('Overview', 'one-base-theme'),
            'framework-specifications' => __('Framework Specifications', 'one-base-theme'),
            'add-ons' => __('Add-ons', 'one-base-theme'),
            'testimonials' => __('Testimonials', 'one-base-theme'),
            'training-team' => __('Training team', 'one-base-theme'),
            'corporate-booking' => __('Corporate booking', 'one-base-theme'),
            'course-faqs' => __('FAQs', 'one-base-theme'),
        ];
        $links = [];
        $tags = new \WP_HTML_Tag_Processor($content);
        while ($tags->next_tag()) {
            $id = $tags->get_attribute('id');
            if (is_string($id) && isset($labels[$id])) {
                $links[$id] = sprintf('<a href="#%s">%s</a>', esc_attr($id), esc_html($labels[$id]));
            }
        }
        if (count($links) < 2) {
            return $content;
        }

        return sprintf(
            '<nav class="a2e-course-navigation alignfull" aria-label="%s">%s</nav>',
            esc_attr__('Course sections', 'one-base-theme'),
            implode('', $links)
        ) . $content;
    }

    /** Leave the editor's price empty until a rate is supplied. Never infer a fee from a filter band. */
    public function course_enquiry_price(mixed $value, string $source, array $args, \WP_Block $block): mixed
    {
        if ($source === 'acf/field' && ($args['key'] ?? '') === 'field_one202x_course_details_price'
            && in_array('a2e-course-profile__price', explode(' ', $block->attributes['className'] ?? ''), true)
            && trim((string) $value) === '' && is_singular('course')) {
            return esc_html__('Price on request', 'one-base-theme');
        }

        return $value;
    }

    /** Use the editor's manual excerpt when the service has no separate ACF summary. */
    public function service_hero_summary(mixed $value, string $source, array $args, \WP_Block $block): mixed
    {
        if ($source !== 'acf/field' || ($args['key'] ?? '') !== 'field_one202x_service_details_summary'
            || ($block->attributes['className'] ?? '') !== 'a2e-hero003__description'
            || trim((string) $value) !== '' || !is_singular('service')) {
            return $value;
        }
        $post = get_queried_object();
        return $post instanceof \WP_Post && has_excerpt($post)
            ? esc_html(wp_strip_all_tags($post->post_excerpt))
            : $value;
    }

    /** Keep the service header useful if a course list or enquiry section is omitted. */
    public function service_hero_links(string $content, array $block): string
    {
        if (($block['attrs']['tagName'] ?? '') !== 'main' || !is_singular('service')) {
            return $content;
        }

        $fallbacks = ['#service-courses' => '/courses/', '#service-enquiry' => '/contact-us/'];
        $tags = new \WP_HTML_Tag_Processor($content);
        while ($tags->next_tag()) {
            $id = $tags->get_attribute('id');
            if (is_string($id)) {
                unset($fallbacks['#' . $id]);
                if (!$fallbacks) {
                    return $content;
                }
            }
        }

        $tags = new \WP_HTML_Tag_Processor($content);
        while ($tags->next_tag(['tag_name' => 'A', 'class_name' => 'a2e-service-hero__action'])) {
            $href = $tags->get_attribute('href');
            if (is_string($href) && isset($fallbacks[$href])) {
                $tags->set_attribute('href', home_url($fallbacks[$href]));
            }
        }
        return $tags->get_updated_html();
    }

    /** Keep the parent URL and give linked dropdowns their own native toggle button. */
    public function linked_dropdown_context(\WP_Block_List $blocks): \WP_Block_List
    {
        // Navigation renders its saved menu directly, bypassing render_block_context.
        foreach ($blocks as $block) {
            if ($block->name === 'core/navigation-submenu'
                && in_array('is-style-a2e-linked-dropdown', explode(' ', $block->attributes['className'] ?? ''), true)) {
                $block->context['submenuVisibility'] = 'hover';
                $block->context['openSubmenusOnClick'] = null;
                $block->context['showSubmenuIcon'] = true;
            }
            if ($block->inner_blocks instanceof \WP_Block_List) {
                $this->linked_dropdown_context($block->inner_blocks);
            }
        }
        return $blocks;
    }

    /** Enhance only opted-in submenus; Core still renders links, buttons and open state. */
    public function linked_dropdown_interactivity(string $content): string
    {
        $tags = new \WP_HTML_Tag_Processor($content);
        $found = false;
        while ($tags->next_tag(['tag_name' => 'LI', 'class_name' => 'is-style-a2e-linked-dropdown'])) {
            $found = true;
            $tags->set_attribute('data-wp-on--pointerenter', 'one-202x/navigation::actions.enter');
            $tags->set_attribute('data-wp-on--pointerleave', 'one-202x/navigation::actions.leave');
            $tags->set_attribute('data-wp-on--keydown', 'one-202x/navigation::actions.escape');
            $tags->set_attribute('data-wp-on-window--keydown', 'one-202x/navigation::actions.escape');
            $tags->set_attribute('data-wp-on-window--click', 'one-202x/navigation::actions.outside');
            if ($tags->next_tag(['tag_name' => 'BUTTON', 'class_name' => 'wp-block-navigation-submenu__toggle'])) {
                $tags->set_attribute('data-wp-on--click', 'one-202x/navigation::actions.toggle');
            }
        }
        if ($found) {
            $path = 'assets/js/patterns/head/head001_navigation.js';
            wp_enqueue_script_module('one-202x-linked-navigation', get_theme_file_uri($path),
                ['@wordpress/interactivity'], (new Assets())->version($path));
        }
        return $tags->get_updated_html();
    }

    /**
     * Prevent the nested mobile Navigation from inheriting the open state of
     * its parent overlay. Core can then manage each submenu independently.
     *
     * @param array<string, mixed> $block
     */
    public function isolate_mobile_navigation_context(
        string $block_content,
        array $block
    ): string {
        $class_name = $block['attrs']['className'] ?? '';

        if (!is_string($class_name)) {
            return $block_content;
        }

        $classes = preg_split('/\s+/', trim($class_name)) ?: [];

        if (!in_array('one-202x-mobile-nav__menu', $classes, true)) {
            // Leave all navigation except the theme's designated mobile menu unchanged.
            return $block_content;
        }

        // Adjust the rendered element with WordPress's HTML parser; do not rewrite
        // the saved Navigation block or attempt to replace HTML with a regular expression.
        $processor = new \WP_HTML_Tag_Processor($block_content);

        if (
            !$processor->next_tag([
                'class_name' => 'one-202x-mobile-nav__menu',
            ])
        ) {
            return $block_content;
        }

        // Give this nested Navigation its own initially closed interaction state.
        // WordPress's existing navigation script remains responsible for opening it.
        $processor->set_attribute(
            'data-wp-context',
            (string) wp_json_encode([
                'overlayOpenedBy' => [
                    'click' => false,
                    'hover' => false,
                    'focus' => false,
                ],
            ])
        );

        return $processor->get_updated_html();
    }

    public function register(): void
    {
        register_block_style('core/navigation-submenu', [
            'name' => 'a2e-linked-dropdown',
            'label' => __('A2E linked dropdown', 'one-base-theme'),
        ]);
        $assets = new Assets();
        $view_script = 'blocks/media-cover/view.js';

        // Register the shared Media Cover player under the handle its metadata uses.
        // Registration makes it available; the block requests it when needed.
        wp_register_script(
            'one-202x-media-cover-view',
            get_theme_file_uri($view_script),
            array(),
            $assets->version($view_script),
            array(
                'in_footer' => true,
                'strategy'  => 'defer',
            )
        );

        // Child block metadata overrides the matching parent directory.
        $metadata_files = [];
        $theme_roots = array_unique([get_template_directory(), get_stylesheet_directory()]);

        foreach ($theme_roots as $theme_root) {
            foreach (glob($theme_root . '/blocks/*/block.json') ?: [] as $file) {
                $metadata_files[basename(dirname($file))] = $file;
            }
        }

        ksort($metadata_files);

        foreach ($metadata_files as $file) {
            // WordPress reads attributes, supports, assets and render.php from block.json.
            // Adding a block directory therefore does not require another entry in App.
            $block_type = register_block_type($file);

            if (!$block_type) {
                continue;
            }

            // Connect JavaScript translation files for scripts that use wp-i18n.
            // Use the textdomain Core registered from block.json.
            foreach (array_merge($block_type->editor_script_handles, $block_type->script_handles, $block_type->view_script_handles) as $handle) {
                $script = wp_scripts()->registered[$handle] ?? null;
                $textdomain = $script->textdomain ?? '';

                if ($script && is_string($textdomain) && $textdomain !== '' && in_array('wp-i18n', $script->deps, true)) {
                    // Parent blocks keep their own catalogue when a child has translations.
                    wp_set_script_translations($handle, $textdomain, dirname($file, 3) . '/languages');
                }
            }
        }
    }
}
