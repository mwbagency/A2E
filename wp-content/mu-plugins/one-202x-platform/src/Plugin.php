<?php

declare(strict_types=1);

namespace One202x\Platform;

use One202x\Platform\Acf\Groups\CategoryColourFields;
use One202x\Platform\Acf\Groups\SiteContactFields;
use One202x\Platform\Content\SiteContacts;

final class Plugin
{
    public function register_hooks(): void
    {
        (new SiteContacts())->register_hooks();
        (new SiteContactFields())->register_hooks();
        (new CategoryColourFields())->register_hooks();

        // A category can appear on unrelated cached pages, including the homepage.
        foreach (['added_term_meta', 'updated_term_meta', 'deleted_term_meta'] as $hook) {
            add_action($hook, static function ($meta_id, $term_id, $key): void {
                if ($key === CategoryColourFields::META_KEY) {
                    do_action('cache_enabler_clear_site_cache');
                }
            }, 10, 3);
        }

        // Field definitions are versioned in the owning content modules.
        add_filter('acf/settings/show_admin', '__return_false');

        add_filter('acf/settings/enable_datastore', '__return_true');
    }
}
