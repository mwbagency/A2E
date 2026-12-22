<?php

declare(strict_types=1);

namespace One202x\Platform\Acf\Groups;

use One202x\Platform\Acf\FieldGroup;
use One202x\Platform\Acf\Location;

final class CategoryColourFields extends FieldGroup
{
    public const META_KEY = 'a2e_category_colour';
    public const TAXONOMIES = [
        'category', 'course_category', 'event_category', 'service_category', 'case_study_category',
        'course_difficulty', 'course_validation', 'course_duration', 'course_price',
        'faq_category', 'team_member_category', 'testimonial_category', 'product_cat',
    ];

    public function id(): string { return 'category_appearance'; }
    public function title(): string { return __('Category appearance', 'one-202x-platform'); }
    public function location(): array { return Location::taxonomies(...self::TAXONOMIES); }

    public function fields(): array
    {
        return [[
            'id' => 'colour',
            'name' => self::META_KEY,
            'label' => __('Category colour', 'one-202x-platform'),
            'type' => 'color_picker',
            'instructions' => __('Choose the colour used wherever this category appears. Clear it to use the theme default.', 'one-202x-platform'),
            'enable_opacity' => false,
            'return_format' => 'string',
        ]];
    }
}
