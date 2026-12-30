<?php

namespace App;

/*
|--------------------------------------------------------------------------
| "Dupliceren" link in the Pagina's and Blog Posts lists
|--------------------------------------------------------------------------
*/

function sg_can_duplicate(\WP_Post $post): bool
{
    return in_array($post->post_type, ['page', 'post', 'sg_blog'], true)
        && current_user_can('edit_post', $post->ID)
        && current_user_can(get_post_type_object($post->post_type)->cap->create_posts);
}

foreach (['page_row_actions', 'post_row_actions'] as $hook) {
    add_filter($hook, function (array $actions, \WP_Post $post) {
        if ($post->post_status !== 'trash' && sg_can_duplicate($post)) {
            $url = wp_nonce_url(admin_url("admin.php?action=sg_duplicate&post={$post->ID}"), "sg_duplicate_{$post->ID}");
            $actions['sg_duplicate'] = sprintf(
                '<a href="%s" aria-label="%s">Dupliceren</a>',
                esc_url($url),
                esc_attr(sprintf('Maak een kopie van "%s"', $post->post_title))
            );
        }
        return $actions;
    }, 10, 2);
}

add_action('admin_action_sg_duplicate', function () {
    $post = get_post((int) ($_GET['post'] ?? 0));
    check_admin_referer('sg_duplicate_' . ($post->ID ?? 0));
    if (!$post || !sg_can_duplicate($post)) {
        wp_die('Je mag deze pagina niet dupliceren.', '', ['response' => 403]);
    }

    // WordPress unslashes what it stores; without wp_slash() the block
    // settings lose their backslashes and show up as "u003c" codes.
    $copyId = wp_insert_post(wp_slash([
        'post_type'      => $post->post_type,
        'post_status'    => 'draft',
        'post_title'     => $post->post_title . ' (kopie)',
        'post_content'   => $post->post_content,
        'post_excerpt'   => $post->post_excerpt,
        'post_password'  => $post->post_password,
        'post_parent'    => $post->post_parent,
        'menu_order'     => $post->menu_order,
        'comment_status' => $post->comment_status,
        'ping_status'    => $post->ping_status,
    ]), true);
    if (is_wp_error($copyId)) {
        wp_die(esc_html($copyId->get_error_message()));
    }

    foreach (get_object_taxonomies($post->post_type) as $taxonomy) {
        wp_set_object_terms($copyId, wp_get_object_terms($post->ID, $taxonomy, ['fields' => 'ids']), $taxonomy);
    }

    foreach (get_post_meta($post->ID) as $key => $values) {
        if (in_array($key, ['_edit_lock', '_edit_last', '_wp_old_slug', '_wp_old_date'], true)) {
            continue;
        }
        foreach ($values as $value) {
            add_post_meta($copyId, $key, wp_slash(maybe_unserialize($value)));
        }
    }

    wp_safe_redirect(get_edit_post_link($copyId, 'raw'));
    exit;
});
