<?php
/** The current article followed by other records of the same type. */
defined('ABSPATH') || exit;
$case_study = $args['post_type'] === 'case_study';
?>
<!-- wp:group {"align":"full","className":"one-202x-pattern-page007_post","style":{"spacing":{"blockGap":"0"}},"layout":{"type":"default"}} -->
<div class="wp-block-group alignfull one-202x-pattern-page007_post">
    <!-- wp:group {"tagName":"article","className":"a2e-post-article","backgroundColor":"base","textColor":"contrast","layout":{"type":"constrained"}} -->
    <article class="wp-block-group a2e-post-article has-contrast-color has-base-background-color has-text-color has-background">
        <?php if ($case_study) : ?>
            <!-- wp:one-202x/post-details {"className":"a2e-post-article__details"} /-->
            <!-- wp:post-featured-image {"sizeSlug":"large","className":"a2e-post-article__image"} /-->
        <?php endif; ?>
        <!-- wp:post-content {"className":"a2e-post-article__content","layout":{"type":"constrained"}} /-->

        <?php if (!$case_study) : ?>
            <!-- wp:group {"className":"a2e-post-article__byline","layout":{"type":"flex","flexWrap":"wrap","justifyContent":"space-between","verticalAlignment":"top"}} -->
            <div class="wp-block-group a2e-post-article__byline">
                <!-- wp:group {"className":"a2e-post-article__author","style":{"spacing":{"blockGap":"0"}},"layout":{"type":"default"}} -->
                <div class="wp-block-group a2e-post-article__author">
                    <!-- wp:post-author-name {"isLink":true} /-->
                    <!-- wp:post-author-biography /-->
                </div>
                <!-- /wp:group -->

                <!-- wp:group {"className":"a2e-post-header__sharing","layout":{"type":"default"}} -->
                <div class="wp-block-group a2e-post-header__sharing">
                    <!-- wp:shortcode -->
                    [addtoany]
                    <!-- /wp:shortcode -->
                </div>
                <!-- /wp:group -->
            </div>
            <!-- /wp:group -->
        <?php endif; ?>
    </article>
    <!-- /wp:group -->

    <!-- wp:group {"align":"full","className":"one-202x-pattern-show011_content-feed","backgroundColor":"base","textColor":"contrast","layout":{"type":"default"}} -->
    <div class="wp-block-group alignfull one-202x-pattern-show011_content-feed has-contrast-color has-base-background-color has-text-color has-background">
        <!-- wp:group {"className":"a2e-content-feed__intro","layout":{"type":"default"}} -->
        <div class="wp-block-group a2e-content-feed__intro">
            <!-- wp:heading {"fontSize":"h-2"} -->
            <h2 class="wp-block-heading has-h-2-font-size"><?php echo esc_html($args['related_title']); ?></h2>
            <!-- /wp:heading -->

            <!-- wp:group {"className":"a2e-content-feed__description","layout":{"type":"default"}} -->
            <div class="wp-block-group a2e-content-feed__description">
                <!-- wp:group {"className":"a2e-button-group","layout":{"type":"flex","flexWrap":"wrap"},"style":{"spacing":{"blockGap":"var:preset|spacing|sm"}}} -->
                <div class="wp-block-group a2e-button-group">
                    <!-- wp:one-202x/icon-button {"backgroundColor":"contrast","textColor":"base","className":"a2e-button","showIcon":false,"iconPosition":"right","text":<?php echo wp_json_encode($args['archive_label'], JSON_HEX_TAG | JSON_HEX_AMP); ?>,"url":<?php echo wp_json_encode($args['archive_url'], JSON_HEX_TAG | JSON_HEX_AMP); ?>} -->
                        <!-- wp:icon {"icon":"core/arrow-right","lock":{"move":true,"remove":true}} /-->
                    <!-- /wp:one-202x/icon-button -->
                </div>
                <!-- /wp:group -->
            </div>
            <!-- /wp:group -->
        </div>
        <!-- /wp:group -->

        <!-- wp:query {"query":{"perPage":4,"pages":0,"offset":0,"postType":<?php echo wp_json_encode($args['post_type']); ?>,"order":"desc","orderBy":"date","author":"","search":"","exclude":[],"excludeCurrent":true,"sticky":"ignore","inherit":false},"layout":{"type":"default"}} -->
        <div class="wp-block-query">
            <!-- wp:post-template {"layout":{"type":"grid","columnCount":4}} -->
                <!-- wp:one-202x/content-card {"headingLevel":3} /-->
            <!-- /wp:post-template -->
        </div>
        <!-- /wp:query -->
    </div>
    <!-- /wp:group -->
</div>
<!-- /wp:group -->
