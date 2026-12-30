<?php

namespace App;

/**
 * Every block can optionally override its main heading's font family and
 * size (set via the shared "Lettertype" panel in the block editor). Both
 * default to empty, meaning "use the block's own styling" — this only
 * returns something once an editor explicitly picks a font or size.
 *
 * A $prefix (e.g. 'quote') reads {$prefix}FontFamily/{$prefix}FontSize
 * instead, and also applies a matching {$prefix}Color — used by the
 * "Quote" panel so a block's optional quote can be styled
 * independently from its heading.
 *
 * @param object $attributes Block attributes (as passed to a Blade view).
 * @param string $prefix Attribute key prefix, or '' for the heading.
 * @return string Inline CSS declarations, or '' when nothing is overridden.
 */
function sg_typography_style($attributes, string $prefix = ''): string
{
    // Built-in theme fonts + fonts added under Weergave → Lettertypen (app/fonts.php).
    // A key for a font that has since been removed simply isn't in the map,
    // so that block falls back to its own default font.
    $fontFamilyMap = sg_font_family_map();

    $familyKey = $prefix === '' ? 'fontFamily' : $prefix . 'FontFamily';
    $sizeKey   = $prefix === '' ? 'fontSize'   : $prefix . 'FontSize';
    $colorKey  = $prefix === '' ? null         : $prefix . 'Color';

    $style = '';

    $fontFamily = $attributes->{$familyKey} ?? '';
    if ($fontFamily && isset($fontFamilyMap[$fontFamily])) {
        $style .= 'font-family:' . $fontFamilyMap[$fontFamily] . ';';
    }

    $fontSize = $attributes->{$sizeKey} ?? 0;
    if ($fontSize) {
        $fontSize = intval($fontSize);

        // Body-sized text (quotes, signatures, paragraphs) keeps its size:
        // shrinking it like a heading made e.g. 16px text 9px on a phone.
        if ($fontSize < 28) {
            $style .= "font-size:{$fontSize}px;";
            $fontSize = 0;
        }
    }
    if ($fontSize) {
        // A custom size is still meant to be a *responsive* heading, not a
        // fixed pixel value — otherwise it stops shrinking on mobile while
        // every other (unmodified) heading keeps shrinking, so a size that
        // was deliberately bigger or smaller than the default on desktop
        // can end up on the wrong side of it on a phone. Scaling both the
        // viewport-relative part and the mobile floor off the same number
        // keeps two different custom sizes in the same order at any width.
        $min = round($fontSize * 0.55, 1);
        $vw  = round($fontSize / 14.7, 2);
        $style .= "font-size:clamp({$min}px, {$vw}vw, {$fontSize}px);";
    }

    if ($colorKey) {
        $color = $attributes->{$colorKey} ?? '';
        if ($color) {
            $style .= "color:{$color};";
        }
    }

    return $style;
}

/**
 * Find the first block matching $blockName, searching innerBlocks too.
 *
 * @param array $blocks As returned by parse_blocks().
 */
function sg_find_block_recursive(array $blocks, string $blockName): ?array
{
    foreach ($blocks as $block) {
        if (($block['blockName'] ?? null) === $blockName) {
            return $block;
        }
        if (!empty($block['innerBlocks'])) {
            $found = sg_find_block_recursive($block['innerBlocks'], $blockName);
            if ($found) {
                return $found;
            }
        }
    }
    return null;
}

/**
 * The Appointment planner's shoot types come from whichever Price Overview
 * (sg/prices) block exists on the site, instead of being hand-maintained
 * on the planner block itself — so adding a package there automatically
 * shows up as a choosable shoot type in the planner, with no extra step.
 *
 * @return array List of ['name' => ..., 'sub' => ...] packages.
 */
function sg_get_price_packages(): array
{
    $fallback = [
        ['name' => 'Newborn shoot', 'sub' => '0 – 2 weken'],
        ['name' => 'Baby & sitter', 'sub' => '3 – 12 maanden'],
        ['name' => 'Gezinsshoot',   'sub' => 'Alle leeftijden'],
        ['name' => 'Mini shoot',    'sub' => 'Snel & intiem'],
    ];

    $post  = get_post();
    $block = $post ? sg_find_block_recursive(parse_blocks($post->post_content), 'sg/prices') : null;

    // The planner modal is usually added once, sitewide — if the current
    // page doesn't itself hold a Price Overview block, fall back to the
    // first published page that does.
    if (!$block) {
        global $wpdb;
        $pageId = $wpdb->get_var(
            "SELECT ID FROM {$wpdb->posts}
             WHERE post_status = 'publish'
             AND post_content LIKE '%sg/prices%'
             LIMIT 1"
        );
        if ($pageId) {
            $otherPost = get_post($pageId);
            $block = $otherPost ? sg_find_block_recursive(parse_blocks($otherPost->post_content), 'sg/prices') : null;
        }
    }

    $packages = $block['attrs']['packages'] ?? null;

    return !empty($packages) ? $packages : $fallback;
}

/**
 * WordPress returns titles/excerpts already HTML-encoded (wptexturize turns
 * ' into &#8217; etc.). Blade's {{ }} escapes again, which printed literal
 * "foto&#8217;s". Decode once here so {{ }} escapes exactly once.
 */
function sg_plain(?string $text): string
{
    return html_entity_decode(wp_strip_all_tags((string) $text), ENT_QUOTES | ENT_HTML5, 'UTF-8');
}

/**
 * Blog posts = pages tagged with a "Blog Map" (sg_blog_folder) term that
 * contain an sg/blog-post block. Returns them newest first, normalised with
 * the article's own category, date, intro and feature image, so overview
 * and preview blocks never need posts entered by hand.
 *
 * @return array<int, array{id:int,url:string,title:string,excerpt:string,category:string,date:string,image_id:int,image_url:string}>
 */
function sg_blog_posts(string $folderSlug = 'blogposts', int $limit = -1, array $exclude = []): array
{
    if ($folderSlug === '') {
        return [];
    }

    $pages = get_posts([
        'post_type'      => 'page',
        'post_status'    => 'publish',
        'posts_per_page' => $limit,
        'orderby'        => 'date',
        'order'          => 'DESC',
        'post__not_in'   => $exclude,
        'tax_query'      => [[
            'taxonomy' => 'sg_blog_folder',
            'field'    => 'slug',
            'terms'    => $folderSlug,
        ]],
    ]);

    return array_map(function (\WP_Post $page) {
        $attrs = [];
        foreach (parse_blocks($page->post_content) as $block) {
            if (($block['blockName'] ?? '') === 'sg/blog-post') {
                $attrs = $block['attrs'] ?? [];
                break;
            }
        }

        $imageId = (int) ($attrs['featureImageId'] ?? 0) ?: (int) get_post_thumbnail_id($page);
        $excerpt = ($attrs['excerpt'] ?? '') ?: $page->post_excerpt;

        return [
            'id'        => $page->ID,
            'url'       => get_permalink($page),
            'title'     => sg_plain(get_the_title($page)),
            'excerpt'   => sg_plain($excerpt ?: wp_trim_words($page->post_content, 20)),
            'category'  => sg_plain($attrs['category'] ?? 'Verhalen'),
            // Empty date field on the article = its publish date.
            'date'      => sg_plain(($attrs['date'] ?? '') ?: get_the_date('j F Y', $page)),
            'image_id'  => $imageId,
            'image_url' => (string) ($attrs['featureImageUrl'] ?? ''),
        ];
    }, $pages);
}

/**
 * The article's content as one list of blocks. Articles from before the
 * "Foto's" block stored single photos as 'image' and the closing gallery in
 * a separate attribute; both are returned as 'photos' blocks.
 */
function sg_article_blocks(object $attributes): array
{
    $photos = fn (array $images, int $columns) => ['type' => 'photos', 'images' => $images, 'columns' => $columns, 'ratio' => 'original'];

    $blocks = array_map(fn (array $block) => ($block['type'] ?? '') === 'image'
        ? $photos([['id' => $block['imageId'] ?? null, 'url' => $block['imageUrl'] ?? '', 'caption' => $block['caption'] ?? '']], 1)
        : $block, (array) ($attributes->contentBlocks ?? []));

    if (!empty($attributes->galleryImages)) {
        $blocks[] = $photos((array) $attributes->galleryImages, 2);
    }

    return $blocks;
}

/** Width divided by height of a photo in an article, as displayed. */
function sg_photo_ratio(array $image, string $ratio): float
{
    $fixed = ['landscape' => 3 / 2, 'portrait' => 4 / 5, 'square' => 1];
    if (isset($fixed[$ratio])) {
        return $fixed[$ratio];
    }

    $src = !empty($image['id']) ? wp_get_attachment_image_src((int) $image['id'], 'large') : false;

    return $src && $src[2] ? round($src[1] / $src[2], 4) : 3 / 2;
}
