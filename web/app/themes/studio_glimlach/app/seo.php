<?php

namespace App;

/*
|--------------------------------------------------------------------------
| SEO & social sharing
|--------------------------------------------------------------------------
|
| Every page gets a meta description, Open Graph / Twitter tags (the preview
| shown when a link is shared on WhatsApp, Facebook, LinkedIn, ...) and the
| homepage gets LocalBusiness structured data for Google.
|
| Per page: the "SEO" panel in the editor sidebar (description + share image).
| Left empty, sensible fallbacks are used: the page excerpt, the blog-post or
| package intro, and finally the site-wide default under Instellingen →
| Algemeen. Images fall back to the page's own hero/feature image.
|
*/

const SG_SEO_DESC_META   = '_sg_seo_description';
const SG_SEO_IMAGE_META  = '_sg_seo_image';
const SG_SEO_DEFAULT_OPT = 'sg_seo_default_description';
const SG_SEO_IMAGE_OPT   = 'sg_seo_default_image';

add_action('init', function () {
    foreach (['page', 'post', 'sg_blog'] as $type) {
        register_post_meta($type, SG_SEO_DESC_META, [
            'type' => 'string', 'single' => true, 'show_in_rest' => true, 'default' => '',
            'sanitize_callback' => 'sanitize_textarea_field',
            'auth_callback' => fn () => current_user_can('edit_posts'),
        ]);
        register_post_meta($type, SG_SEO_IMAGE_META, [
            'type' => 'integer', 'single' => true, 'show_in_rest' => true, 'default' => 0,
            'auth_callback' => fn () => current_user_can('edit_posts'),
        ]);
    }
});

/* ── Site-wide defaults: Instellingen → Algemeen ─────────────────────────── */

add_action('admin_init', function () {
    register_setting('general', SG_SEO_DEFAULT_OPT, ['type' => 'string', 'sanitize_callback' => 'sanitize_textarea_field', 'default' => '']);
    register_setting('general', SG_SEO_IMAGE_OPT, ['type' => 'integer', 'sanitize_callback' => 'absint', 'default' => 0]);

    add_settings_section('sg_seo', __('Vindbaarheid (SEO) & delen', 'sage'), function () {
        echo '<p>' . esc_html__('Gebruikt voor pagina\'s zonder eigen SEO-omschrijving of deelafbeelding (instelbaar per pagina in de zijbalk "SEO").', 'sage') . '</p>';
    }, 'general');

    add_settings_field(SG_SEO_DEFAULT_OPT, __('Standaard omschrijving', 'sage'), function () {
        printf('<textarea name="%s" rows="3" class="large-text" maxlength="300">%s</textarea><p class="description">%s</p>',
            esc_attr(SG_SEO_DEFAULT_OPT), esc_textarea((string) get_option(SG_SEO_DEFAULT_OPT, '')),
            esc_html__('Zo\'n 120–155 tekens. Verschijnt in Google onder de titel.', 'sage'));
    }, 'general', 'sg_seo');

    add_settings_field(SG_SEO_IMAGE_OPT, __('Standaard deelafbeelding (ID)', 'sage'), function () {
        $id = (int) get_option(SG_SEO_IMAGE_OPT, 0);
        printf('<input type="number" name="%s" value="%s" class="small-text" /> %s<p class="description">%s</p>',
            esc_attr(SG_SEO_IMAGE_OPT), $id ?: '', $id ? wp_get_attachment_image($id, [60, 60]) : '',
            esc_html__('ID van een afbeelding uit de mediabibliotheek (liggend, minstens 1200×630). Leeg = de hero-foto van de homepage.', 'sage'));
    }, 'general', 'sg_seo');
});

/* ── Working out description & image for the current page ─────────────── */

/** First block of a given name in a post, or null. */
function sg_find_block(int $postId, string $name): ?array
{
    foreach (parse_blocks((string) get_post_field('post_content', $postId)) as $block) {
        if (($block['blockName'] ?? '') === $name) {
            return $block;
        }
    }
    return null;
}

function sg_trim_description(string $text, int $max = 158): string
{
    $text = trim(preg_replace('/\s+/', ' ', sg_plain($text)));
    if (mb_strlen($text) <= $max) {
        return $text;
    }
    $cut = mb_substr($text, 0, $max - 1);
    return rtrim(mb_substr($cut, 0, (int) mb_strrpos($cut, ' ')), ' ,.;:') . '…';
}

function sg_seo_description(): string
{
    $id = is_singular() ? (int) get_queried_object_id() : 0;
    if ($id) {
        // Written by hand in the SEO panel: use exactly as entered.
        $own = trim((string) get_post_meta($id, SG_SEO_DESC_META, true));
        if ($own !== '') {
            return $own;
        }
        // Otherwise derive it from the page itself, shortened to fit Google.
        $candidates = [
            get_post_field('post_excerpt', $id),
            sg_find_block($id, 'sg/blog-post')['attrs']['excerpt'] ?? '',
            sg_find_block($id, 'sg/package-detail')['attrs']['description'] ?? '',
        ];
        foreach ($candidates as $text) {
            if (trim(wp_strip_all_tags((string) $text)) !== '') {
                return sg_trim_description((string) $text);
            }
        }
    }
    $default = (string) get_option(SG_SEO_DEFAULT_OPT, '');
    return sg_trim_description($default !== '' ? $default : (string) get_bloginfo('description'));
}

function sg_seo_image_id(): int
{
    $id = is_singular() ? (int) get_queried_object_id() : 0;
    if ($id) {
        $candidates = [
            (int) get_post_meta($id, SG_SEO_IMAGE_META, true),
            (int) get_post_thumbnail_id($id),
            (int) (sg_find_block($id, 'sg/opening')['attrs']['imageId'] ?? 0),
            (int) (sg_find_block($id, 'sg/blog-post')['attrs']['featureImageId'] ?? 0),
            (int) (sg_find_block($id, 'sg/package-detail')['attrs']['images'][0]['id'] ?? 0),
            (int) (sg_find_block($id, 'sg/package-detail')['attrs']['imageId'] ?? 0),
        ];
        foreach ($candidates as $img) {
            if ($img) return $img;
        }
    }
    $default = (int) get_option(SG_SEO_IMAGE_OPT, 0);
    if ($default) return $default;
    $front = (int) get_option('page_on_front');
    return $front ? (int) (sg_find_block($front, 'sg/opening')['attrs']['imageId'] ?? 0) : 0;
}

/* ── Output ─────────────────────────────────────────────────────────────── */

add_action('wp_head', function () {
    if (is_404() || is_search()) {
        echo "<meta name=\"robots\" content=\"noindex\">\n";
        return;
    }

    $title       = wp_get_document_title();
    $description = sg_seo_description();
    $url         = is_singular() ? get_permalink() : home_url(add_query_arg([], $GLOBALS['wp']->request ?? ''));
    $isArticle   = is_singular() && sg_find_block((int) get_queried_object_id(), 'sg/blog-post');
    $imageId     = sg_seo_image_id();
    $image       = $imageId ? wp_get_attachment_image_src($imageId, 'large') : null;

    $tags = [
        ['name', 'description', $description],
        ['property', 'og:locale', str_replace('-', '_', get_bloginfo('language'))],
        ['property', 'og:site_name', get_bloginfo('name')],
        ['property', 'og:type', $isArticle ? 'article' : 'website'],
        ['property', 'og:title', $title],
        ['property', 'og:description', $description],
        ['property', 'og:url', $url],
        ['name', 'twitter:card', $image ? 'summary_large_image' : 'summary'],
        ['name', 'twitter:title', $title],
        ['name', 'twitter:description', $description],
    ];
    if ($image) {
        $tags[] = ['property', 'og:image', $image[0]];
        $tags[] = ['property', 'og:image:width', (string) $image[1]];
        $tags[] = ['property', 'og:image:height', (string) $image[2]];
        $tags[] = ['property', 'og:image:alt', (string) get_post_meta($imageId, '_wp_attachment_image_alt', true)];
        $tags[] = ['name', 'twitter:image', $image[0]];
    }

    foreach ($tags as [$attr, $key, $value]) {
        if ((string) $value === '') continue;
        printf("<meta %s=\"%s\" content=\"%s\">\n", $attr, esc_attr($key), esc_attr((string) $value));
    }

    // Structured data for Google (homepage only): who/where the studio is,
    // taken from the footer settings so it never drifts from what's shown.
    if (is_front_page()) {
        $f = sg_footer_settings();
        $data = array_filter([
            '@context'    => 'https://schema.org',
            '@type'       => 'ProfessionalService',
            'name'        => trim(($f['studioName'] ?? '') . ' ' . ($f['scriptName'] ?? '')) ?: get_bloginfo('name'),
            'description' => $description,
            'url'         => home_url('/'),
            'image'       => $image[0] ?? null,
            'email'       => $f['email'] ?? null,
            'telephone'   => $f['phone'] ?? null,
            'address'     => array_filter([
                '@type'           => 'PostalAddress',
                'streetAddress'   => $f['street'] ?? null,
                'postalCode'      => $f['zip'] ?? null,
                'addressLocality' => $f['city'] ?? null,
                'addressCountry'  => $f['country'] ?? null,
            ]),
            'sameAs'      => array_values(array_filter(array_column((array) ($f['socials'] ?? []), 'url'))),
        ]);
        echo '<script type="application/ld+json">' . wp_json_encode($data, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE) . "</script>\n";
    }
}, 2);
