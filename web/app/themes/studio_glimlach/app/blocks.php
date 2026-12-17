<?php

namespace App;

add_action('init', function () {
    $blocks = [
        'hero-carousel',
        'intro',
        'navigation',
        'opening',
        'about',
        'portfolio',
        'portfolio-full',
        'portfolio-stack',
        'testimonials',
        'client-reviews',
        'blog-preview',
        'blog-archive',
        'blog-post',
        'faq',
        'instagram',
        'catching-finisher',
        'cta',
        'appointment',
        'prices',
        'package-detail',
        'footer'
    ];

    // Same attribute definitions the editor uses (resources/js/block-attributes.json).
    // Registering them here makes WordPress fill in every default before
    // rendering — Gutenberg never saves a value that equals its default, so
    // without this such values silently disappeared on the front end.
    $definitions = json_decode(
        (string) file_get_contents(get_theme_file_path('resources/js/block-attributes.json')),
        true
    ) ?: [];

    foreach ($blocks as $block) {
        register_block_type("sg/{$block}", [
            'api_version' => 3,
            'attributes'  => $definitions["sg/{$block}"] ?? [],
            'render_callback' => function ($attributes, $content) use ($block) {
                // The navigation bar and footer are now site-wide (Weergave →
                // Navigatiebalk / Footer, rendered by the layout). Old copies of
                // these blocks left in page content render nothing, so they
                // can never show up twice.
                if (in_array($block, ['navigation', 'footer'], true)) {
                    return '';
                }

                // Return rendered Blade view
                return \Roots\view("blocks.{$block}", [
                    'attributes' => (object) $attributes,
                    'content' => $content
                ])->render();
            }
        ]);
    }
});

add_filter('allowed_block_types_all', function ($allowed_blocks, $editor_context) {
    // sg/navigation and sg/footer are intentionally missing: both are
    // site-wide settings now (Weergave → Navigatiebalk / Footer).
    return [
        'sg/hero-carousel',
        'sg/intro',
        'sg/opening',
        'sg/about',
        'sg/portfolio',
        'sg/portfolio-full',
        'sg/portfolio-stack',
        'sg/testimonials',
        'sg/client-reviews',
        'sg/blog-preview',
        'sg/blog-archive',
        'sg/blog-post',
        'sg/faq',
        'sg/instagram',
        'sg/catching-finisher',
        'sg/cta',
        'sg/appointment',
        'sg/prices',
        'sg/package-detail',
        // Basic text blocks, so plain text pages (privacy statement, terms)
        // can be written and edited.
        'core/paragraph',
        'core/heading',
        'core/list',
        'core/list-item',
        'core/quote',
        'core/separator'
    ];
}, 10, 2);
