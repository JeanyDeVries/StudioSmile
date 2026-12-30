<?php

namespace App;

/*
|--------------------------------------------------------------------------
| Latest social media posts — Instellingen → Social media
|--------------------------------------------------------------------------
|
| Supplies the Instagram and Facebook cards of the sg/instagram block with
| the newest posts. Both use Meta's official API and need an access token.
|
*/

const SG_SOCIAL_API = [
    'instagram' => 'https://graph.instagram.com/v27.0',
    'facebook'  => 'https://graph.facebook.com/v27.0',
];

const SG_SOCIAL_LABELS = ['instagram' => 'Instagram', 'facebook' => 'Facebook'];

/** Short enough to look live, long enough not to call Meta on every page view. */
const SG_SOCIAL_CACHE_TTL = 5 * MINUTE_IN_SECONDS;

/** @return array|\WP_Error Decoded response. */
function sg_social_request(string $url, array $params)
{
    $response = wp_remote_get($url . '?' . http_build_query($params), ['timeout' => 3]);
    if (is_wp_error($response)) {
        return $response;
    }

    $body = json_decode(wp_remote_retrieve_body($response), true);
    if (wp_remote_retrieve_response_code($response) !== 200 || !is_array($body)) {
        return new \WP_Error('sg_social', $body['error']['message'] ?? 'Onverwacht antwoord van Meta.');
    }

    return $body;
}

/**
 * The newest posts that have a picture, newest first.
 *
 * @return array<int, array{url:string,image:string,alt:string}>
 */
function sg_social_posts(string $platform, int $limit): array
{
    if (!get_option("sg_{$platform}_access_token")) {
        return [];
    }

    $posts = get_transient("sg_{$platform}_posts");
    if ($posts === false) {
        // Cache the previous posts first: other visitors get those instead of
        // waiting for Meta too, and they stay visible when Meta is unreachable.
        // Kept for a day at most, because Meta's image links expire.
        $posts = get_transient("sg_{$platform}_last_posts") ?: [];
        set_transient("sg_{$platform}_posts", $posts, SG_SOCIAL_CACHE_TTL);

        $fetched = sg_fetch_social_posts($platform);
        if (is_wp_error($fetched)) {
            update_option("sg_{$platform}_error", $fetched->get_error_message(), false);
        } else {
            $posts = $fetched;
            delete_option("sg_{$platform}_error");
            set_transient("sg_{$platform}_last_posts", $posts, DAY_IN_SECONDS);
            set_transient("sg_{$platform}_posts", $posts, SG_SOCIAL_CACHE_TTL);
        }
    }

    return array_slice($posts, 0, $limit);
}

/** @return array|\WP_Error */
function sg_fetch_social_posts(string $platform)
{
    if ($platform === 'instagram') {
        sg_refresh_instagram_token();
        $path   = '/me/media';
        $fields = 'media_type,media_url,thumbnail_url,permalink,caption';
    } else {
        $path   = '/' . get_option('sg_facebook_page_id') . '/published_posts';
        $fields = 'full_picture,permalink_url,message';
    }

    $body = sg_social_request(SG_SOCIAL_API[$platform] . $path, [
        'fields'       => $fields,
        'limit'        => 25,
        'access_token' => get_option("sg_{$platform}_access_token"),
    ]);
    if (is_wp_error($body)) {
        return $body;
    }

    $posts = [];
    foreach ($body['data'] ?? [] as $item) {
        $image = ($item['media_type'] ?? '') === 'VIDEO'
            ? ($item['thumbnail_url'] ?? '')
            : ($item['media_url'] ?? $item['full_picture'] ?? '');
        if ($image === '') {
            continue;
        }
        $posts[] = [
            'url'   => esc_url_raw($item['permalink'] ?? $item['permalink_url'] ?? '', ['https']),
            'image' => esc_url_raw($image, ['http', 'https']),
            'alt'   => wp_trim_words($item['caption'] ?? $item['message'] ?? '', 15, '…') ?: 'Bericht op ' . SG_SOCIAL_LABELS[$platform],
        ];
    }

    return $posts;
}

/** Instagram tokens last 60 days; renew in the last two weeks. */
function sg_refresh_instagram_token(): void
{
    if ((int) get_option('sg_instagram_token_expiry') > time() + 2 * WEEK_IN_SECONDS) {
        return;
    }

    $body = sg_social_request('https://graph.instagram.com/refresh_access_token', [
        'grant_type'   => 'ig_refresh_token',
        'access_token' => get_option('sg_instagram_access_token'),
    ]);
    if (!is_wp_error($body) && !empty($body['access_token'])) {
        update_option('sg_instagram_access_token', $body['access_token'], false);
        update_option('sg_instagram_token_expiry', time() + (int) ($body['expires_in'] ?? 60 * DAY_IN_SECONDS), false);
    }
}

/* ── Settings page ──────────────────────────────────────────────────────── */

function sg_disconnect_social(string $platform): void
{
    foreach (['access_token', 'account', 'error'] as $key) {
        delete_option("sg_{$platform}_{$key}");
    }
    delete_option($platform === 'instagram' ? 'sg_instagram_token_expiry' : 'sg_facebook_page_id');
    delete_transient("sg_{$platform}_posts");
    delete_transient("sg_{$platform}_last_posts");
}

/** Checks the token with Meta before storing it. @return true|\WP_Error */
function sg_connect_social(string $platform, string $token)
{
    // Only Facebook pages have a category, so a personal token is refused here.
    $account = sg_social_request(SG_SOCIAL_API[$platform] . '/me', [
        'fields'       => $platform === 'instagram' ? 'user_id,username' : 'id,name,category',
        'access_token' => $token,
    ]);
    if (is_wp_error($account)) {
        return $account;
    }

    sg_disconnect_social($platform);
    update_option("sg_{$platform}_access_token", $token, false);
    update_option("sg_{$platform}_account", $account['username'] ?? $account['name'] ?? '', false);
    if ($platform === 'instagram') {
        // The token's real age is unknown, so renew it after a day (Meta's minimum).
        update_option('sg_instagram_token_expiry', time() + 15 * DAY_IN_SECONDS, false);
    } else {
        update_option('sg_facebook_page_id', $account['id'], false);
    }

    return true;
}

add_action('admin_menu', function () {
    add_options_page('Social media', 'Social media', 'manage_options', 'sg-socials', __NAMESPACE__ . '\\sg_render_socials_page');
});

function sg_render_socials_page(): void
{
    $notice   = null;
    $platform = sanitize_key($_POST['platform'] ?? '');

    if (isset(SG_SOCIAL_API[$platform]) && check_admin_referer("sg_social_{$platform}")) {
        if (isset($_POST['disconnect'])) {
            sg_disconnect_social($platform);
            $notice = ['success', SG_SOCIAL_LABELS[$platform] . ' is ontkoppeld.'];
        } else {
            $token  = preg_replace('/\s+/', '', sanitize_text_field(wp_unslash($_POST['token'] ?? '')));
            $result = sg_connect_social($platform, $token);
            $notice = is_wp_error($result)
                ? ['error', 'Koppelen is niet gelukt. Meta zegt: ' . $result->get_error_message()]
                : ['success', SG_SOCIAL_LABELS[$platform] . ' is gekoppeld.'];
        }
    }

    $steps = [
        'instagram' => [
            'Zorg dat het Instagram-account een professioneel account is (Instagram-app → Instellingen → Accounttype). Met een persoonlijk account werkt het niet.',
            'Ga naar developers.facebook.com → Mijn apps → App maken en kies een zakelijke app met Instagram.',
            'Open in de app Instagram → API-configuratie met Instagram-login, voeg het account toe en klik op "Token genereren".',
            'Plak het token hieronder. Daarna wordt het vanzelf verlengd.',
        ],
        'facebook' => [
            'Open developers.facebook.com/tools/explorer en kies dezelfde app.',
            'Voeg de rechten pages_show_list, pages_read_engagement en pages_read_user_content toe en klik op "Generate Access Token".',
            'Klik op het i-icoon naast het token → "Open in Access Token Tool" → "Extend Access Token" en plak het verlengde token terug in de Explorer.',
            'Kies bij "User or Page" de Facebook-pagina. Het token dat dan verschijnt is het pagina-token: plak dat hieronder.',
        ],
    ];
    ?>
    <div class="wrap">
      <h1>Social media</h1>
      <p>Koppel Instagram en Facebook om in het blok "Socials Grid" automatisch de nieuwste berichten te tonen. Nieuwe berichten staan binnen vijf minuten op de site.</p>
      <?php if ($notice): ?>
        <div class="notice notice-<?php echo esc_attr($notice[0]); ?>"><p><?php echo esc_html($notice[1]); ?></p></div>
      <?php endif; ?>
      <?php foreach (SG_SOCIAL_LABELS as $platform => $label): ?>
        <?php
        $connected = (bool) get_option("sg_{$platform}_access_token");
        $posts     = $connected ? sg_social_posts($platform, 25) : [];
        $error     = $connected ? get_option("sg_{$platform}_error") : '';
        ?>
        <div class="card" style="max-width:760px">
          <h2><?php echo esc_html($label); ?></h2>
          <?php if ($error): ?>
            <p style="color:#b32d2e"><strong>Ophalen lukt niet.</strong> Meta zegt: <?php echo esc_html($error); ?></p>
          <?php elseif ($connected): ?>
            <p><strong>Gekoppeld met <?php echo esc_html(get_option("sg_{$platform}_account")); ?></strong>: <?php echo count($posts); ?> berichten met foto gevonden.</p>
          <?php else: ?>
            <p>Nog niet gekoppeld.</p>
          <?php endif; ?>
          <ol>
            <?php foreach ($steps[$platform] as $step): ?>
              <li><?php echo esc_html($step); ?></li>
            <?php endforeach; ?>
          </ol>
          <form method="post">
            <?php wp_nonce_field("sg_social_{$platform}"); ?>
            <input type="hidden" name="platform" value="<?php echo esc_attr($platform); ?>">
            <p>
              <label for="sg-token-<?php echo esc_attr($platform); ?>">Toegangstoken</label><br>
              <input type="password" class="large-text" id="sg-token-<?php echo esc_attr($platform); ?>" name="token" autocomplete="off">
            </p>
            <p>
              <?php submit_button($connected ? 'Nieuw token opslaan' : 'Koppelen', 'primary', 'connect', false); ?>
              <?php if ($connected) submit_button('Ontkoppelen', 'secondary', 'disconnect', false); ?>
            </p>
          </form>
        </div>
      <?php endforeach; ?>
    </div>
    <?php
}
