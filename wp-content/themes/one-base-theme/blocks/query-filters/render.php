<?php

use One202x\Theme\CategoryColours;
use One202x\Theme\QueryFilters;

defined('ABSPATH') || exit;

$is_preview = wp_is_serving_rest_request();
$parent = $block->context['query'][QueryFilters::CONTEXT_KEY] ?? null;
$post_type = $is_preview ? sanitize_key((string) ($attributes['previewPostType'] ?? '')) : ($parent['post_type'] ?? '');
$source = QueryFilters::source($attributes, $post_type);
$config = $is_preview && $post_type !== ''
    ? QueryFilters::configuration($attributes, $post_type, $post_type, true)
    : ($parent['filters'][$source] ?? null);
if (!$config) {
    return;
}
$parameter = $config['parameter'];
$page_parameter = $parent['page_parameter'] ?? '';
$selected = $config['requested'];
$options = $config['options'];
$heading = trim((string) ($attributes['heading'] ?? ''));
$heading = $heading !== '' ? $heading : ($source === 'sort' ? __('Sort by', 'one-base-theme') : (QueryFilters::sources($post_type)[$source] ?? __('Categories', 'one-base-theme')));
$filter_id = trim((string) ($attributes['anchor'] ?? '')) ?: wp_unique_prefixed_id('one-202x-query-filters-');
$classes = explode(' ', (string) ($attributes['className'] ?? ''));
$is_tabs = in_array('is-style-a2e-category-tabs', $classes, true);
$all_label = trim((string) ($attributes['allLabel'] ?? '')) ?: __('All', 'one-base-theme');
$is_buttons = in_array('is-style-a2e-filter-buttons', $classes, true);
$wrapper = ['id' => $filter_id, 'class' => 'one-202x-query-filters is-' . (($attributes['orientation'] ?? '') === 'vertical' ? 'vertical' : 'horizontal')];
$enhanced = !$is_preview && !empty($block->context['enhancedPagination']);
if ($enhanced || ($is_tabs && !$is_preview)) {
    $wrapper['data-wp-interactive'] = 'one-202x/query-filters';
}
if ($enhanced) {
    $wrapper['data-wp-on--click'] = 'actions.navigate';
    $wrapper['data-wp-on--submit'] = 'actions.navigate';
    if ($source === 'sort') {
        $wrapper['data-wp-on--change'] = 'actions.navigate';
    }
}
$wrapper_attributes = get_block_wrapper_attributes($wrapper);
$request_values = $is_preview ? [] : wp_unslash($_GET);
$clear_url = $is_preview ? '' : remove_query_arg([$parameter, $page_parameter]);
$clear_url .= '#' . rawurlencode($filter_id);
$action = ($is_preview ? '' : remove_query_arg(array_keys($request_values))) . '#' . rawurlencode($filter_id);

if ($is_tabs || $is_buttons) :
    $current_attributes = 'aria-current="true"';
    if ($is_tabs && !$is_preview) {
        $current_attributes .= ' data-wp-init="callbacks.revealTab"';
    }
    ?>
    <nav <?php echo $wrapper_attributes; ?> aria-label="<?php echo esc_attr($heading); ?>">
        <?php if ($is_buttons) : ?><p class="one-202x-query-filters__heading"><?php echo esc_html($heading); ?></p><?php endif; ?>
        <ul class="one-202x-query-filters__options">
            <?php if ($is_tabs) : ?>
                <li><a data-filter-value="" href="<?php echo esc_url($clear_url); ?>" <?php echo $selected === [] ? $current_attributes : ''; ?>><?php echo esc_html($all_label); ?></a></li>
            <?php endif; ?>
            <?php foreach ($options as $slug => $option) :
                $active = in_array((string) $slug, $selected, true);
                $next = $is_tabs ? [(string) $slug] : ($active ? array_diff($selected, [(string) $slug]) : [...$selected, (string) $slug]);
                $url = $next === [] ? $clear_url : add_query_arg($parameter, implode(',', $next), $clear_url);
                ?>
                <li><a<?php echo CategoryColours::attributes($option['colourStyle'] ?? ''); ?> data-filter-value="<?php echo esc_attr($slug); ?>" href="<?php echo esc_url($url); ?>" <?php echo $active ? $current_attributes : ''; ?>><?php echo esc_html($option['label']); ?></a></li>
            <?php endforeach; ?>
        </ul>
        <?php if ($options === []) : ?><p class="one-202x-query-filters__empty"><?php esc_html_e('No options available yet.', 'one-base-theme'); ?></p><?php endif; ?>
    </nav>
<?php return; endif;

$hidden_fields = static function (string $name, mixed $value) use (&$hidden_fields): void {
    if (is_array($value)) {
        foreach ($value as $key => $nested) {
            $hidden_fields($name . '[' . $key . ']', $nested);
        }
    } elseif (is_scalar($value)) {
        printf('<input type="hidden" name="%s" value="%s">', esc_attr($name), esc_attr((string) $value));
    }
};
?>
<div <?php echo $wrapper_attributes; ?>>
    <form class="one-202x-query-filters__form" method="get" action="<?php echo esc_url($action); ?>" data-filter-parameter="<?php echo esc_attr($parameter); ?>">
        <?php if ($source === 'sort') : ?>
            <label class="one-202x-query-filters__heading" for="<?php echo esc_attr($filter_id . '-sort'); ?>"><?php echo esc_html($heading); ?></label>
            <select id="<?php echo esc_attr($filter_id . '-sort'); ?>" name="<?php echo esc_attr($parameter); ?>">
                <?php foreach ($options as $value => $option) : ?>
                    <option value="<?php echo esc_attr($value); ?>" <?php selected($selected[0] ?? 'newest', $value); ?>><?php echo esc_html($option['label']); ?></option>
                <?php endforeach; ?>
            </select>
            <?php if (!$is_preview && empty($block->context['enhancedPagination'])) : ?>
                <button type="submit"><?php esc_html_e('Sort results', 'one-base-theme'); ?></button>
            <?php else : ?>
                <noscript><button type="submit"><?php esc_html_e('Sort results', 'one-base-theme'); ?></button></noscript>
            <?php endif; ?>
        <?php else : ?>
            <fieldset>
                <legend class="one-202x-query-filters__heading"><?php echo esc_html($heading); ?></legend>
                <ul class="one-202x-query-filters__options">
                    <?php foreach ($options as $slug => $option) : ?>
                        <li><label<?php echo CategoryColours::attributes($option['colourStyle'] ?? ''); ?>><input type="checkbox" name="<?php echo esc_attr($parameter); ?>[]" value="<?php echo esc_attr($slug); ?>" <?php checked(in_array((string) $slug, $selected, true)); ?>><span><?php echo esc_html($option['label']); ?></span></label></li>
                    <?php endforeach; ?>
                </ul>
                <div class="one-202x-query-filters__actions">
                    <button type="submit" class="wp-element-button"><?php esc_html_e('Apply filters', 'one-base-theme'); ?></button>
                    <?php if ($selected !== []) : ?><a href="<?php echo esc_url($clear_url); ?>"><?php esc_html_e('Clear filters', 'one-base-theme'); ?></a><?php endif; ?>
                </div>
            </fieldset>
        <?php endif; ?>
        <?php foreach ($request_values as $name => $value) {
            if ((string) $name !== $parameter && (string) $name !== $page_parameter) {
                $hidden_fields((string) $name, $value);
            }
        } ?>
    </form>
</div>
<?php if ($source === 'sort' && isset($parent['course_search'])) :
    $search = $parent['course_search'];
    $search_id = $filter_id . '-search';
    $search_action = remove_query_arg(array_keys($request_values)) . '#' . rawurlencode($search_id);
    ?>
    <form id="<?php echo esc_attr($search_id); ?>" role="search" class="a2e-programmes-grid__search" method="get" action="<?php echo esc_url($search_action); ?>"
        <?php if ($enhanced) : ?>data-wp-interactive="one-202x/query-filters" data-wp-on--submit="actions.navigate"<?php endif; ?>>
        <input type="search" name="<?php echo esc_attr($search['parameter']); ?>" value="<?php echo esc_attr($search['term']); ?>" aria-label="<?php esc_attr_e('Search courses', 'one-base-theme'); ?>" placeholder="<?php esc_attr_e('Search', 'one-base-theme'); ?>">
        <button type="submit" aria-label="<?php esc_attr_e('Search courses', 'one-base-theme'); ?>"></button>
        <?php foreach ($request_values as $name => $value) {
            if ((string) $name !== $search['parameter'] && (string) $name !== $page_parameter) {
                $hidden_fields((string) $name, $value);
            }
        } ?>
    </form>
    <?php if ($enhanced && isset($parent['selected_filter_count'])) : ?>
        <button type="button" class="a2e-programmes-grid__toggle" hidden
            data-wp-interactive="one-202x/query-filters"
            <?php echo wp_interactivity_data_wp_context(['filterIds' => null, 'expanded' => false]); ?>
            data-wp-init="callbacks.connectFilters"
            data-wp-bind--hidden="!context.filterIds"
            data-wp-bind--aria-controls="context.filterIds"
            data-wp-bind--aria-expanded="context.expanded"
            data-wp-on--click="actions.toggleFilters">
            <?php
            if ($parent['selected_filter_count']) {
                /* translators: %s: number of selected course filter options. */
                printf(esc_html__('Filters (%s)', 'one-base-theme'), esc_html(number_format_i18n($parent['selected_filter_count'])));
            } else {
                esc_html_e('Filters', 'one-base-theme');
            }
            ?>
        </button>
    <?php endif; ?>
<?php endif; ?>
