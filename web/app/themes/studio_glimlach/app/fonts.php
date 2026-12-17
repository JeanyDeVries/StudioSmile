<?php

namespace App;

/*
|--------------------------------------------------------------------------
| Custom fonts — Weergave → Lettertypen
|--------------------------------------------------------------------------
|
| Editors can add their own fonts (a Google Font by name, or an uploaded
| .woff2/.woff/.ttf/.otf file). Every font added here:
|   - appears in the "Lettertype" dropdown of every block (and the Quote panel),
|   - is loaded on the front end and inside the block editor,
|   - maps to a CSS font-family stack via sg_font_family_map().
|
| The four theme fonts stay available as built-ins.
|
*/

const SG_FONTS_OPTION = 'sg_custom_fonts';
const SG_FONT_EXTENSIONS = [
    'woff2' => 'font/woff2',
    'woff'  => 'font/woff',
    'ttf'   => 'font/ttf',
    'otf'   => 'font/otf',
];
const SG_FONT_FALLBACKS = [
    'serif'      => 'Serif',
    'sans-serif' => 'Sans-serif',
    'cursive'    => 'Schrijfletter (cursive)',
    'monospace'  => 'Monospace',
];

/**
 * The theme's own fonts: key => [label, CSS value].
 * Keys are what blocks store in their fontFamily attribute, so they never change.
 */
function sg_builtin_fonts(): array
{
    return [
        // Studio Smile: Great Vibes for titles, Montserrat for text.
        'script'    => ['Great Vibes (titels, handschrift)', 'var(--script)'],
        'sans'      => ['Montserrat (tekst)', 'var(--sans)'],
        // Older keys stay valid for content saved before the restyle;
        // both are Montserrat now, so they're hidden from the dropdown.
        'serif'     => ['Montserrat licht', 'var(--serif)', true],
        'mono'      => ['Montserrat labels', 'var(--mono)', true],
        // The previous theme fonts are still self-hosted, so they stay
        // available as extra choices.
        'cormorant' => ['Cormorant Garamond (klassiek serif)', '"Cormorant Garamond", Georgia, serif'],
        'petit'     => ['Petit Formal Script (sierlijk)', '"Petit Formal Script", cursive'],
        'inter'     => ['Inter (strak)', '"Inter", sans-serif'],
    ];
}

/**
 * Saved custom fonts, each normalised to:
 * [key, label, family, source (google|upload), variants, file_id, weight, style, fallback]
 */
function sg_custom_fonts(): array
{
    $fonts = get_option(SG_FONTS_OPTION, []);
    return is_array($fonts) ? array_values(array_filter($fonts, fn ($f) => !empty($f['key']) && !empty($f['family']))) : [];
}

/** A CSS font-family name, quoted. */
function sg_css_family(string $family): string
{
    return "'" . str_replace(["'", '\\', ';', '{', '}'], '', $family) . "'";
}

/**
 * Every selectable font: key => CSS font-family value.
 * Used by sg_typography_style() to turn a block's stored key into CSS.
 */
function sg_font_family_map(): array
{
    $map = [];
    foreach (sg_builtin_fonts() as $key => [, $css]) {
        $map[$key] = $css;
    }
    foreach (sg_custom_fonts() as $font) {
        $map[$font['key']] = sg_css_family($font['family']) . ', ' . ($font['fallback'] ?: 'serif');
    }
    return $map;
}

/** Dropdown options for the block editor: [{label, value}]. */
function sg_font_options(): array
{
    $options = [['label' => 'Standaard', 'value' => '']];
    foreach (sg_builtin_fonts() as $key => $font) {
        if (!empty($font[2])) {
            continue; // hidden legacy key
        }
        $options[] = ['label' => $font[0], 'value' => $key];
    }
    $seen = [];
    foreach (sg_custom_fonts() as $font) {
        if (isset($seen[$font['key']])) {
            continue; // several files (e.g. regular + bold) of one family → one entry
        }
        $seen[$font['key']] = true;
        $options[] = ['label' => $font['label'] ?: $font['family'], 'value' => $font['key']];
    }
    return $options;
}

/** One Google Fonts stylesheet URL per Google font (kept separate so one bad entry can't break the rest). */
function sg_google_font_urls(): array
{
    $urls = [];
    foreach (sg_custom_fonts() as $font) {
        if (($font['source'] ?? '') !== 'google') {
            continue;
        }
        $family = str_replace(' ', '+', $font['family']);
        $spec = !empty($font['variants']) ? ':' . $font['variants'] : '';
        $urls[$font['key'] . md5($spec)] = "https://fonts.googleapis.com/css2?family={$family}{$spec}&display=swap";
    }
    return array_values($urls);
}

/** @font-face rules for uploaded font files. */
function sg_uploaded_fonts_css(): string
{
    $css = '';
    foreach (sg_custom_fonts() as $font) {
        if (($font['source'] ?? '') !== 'upload' || empty($font['file_id'])) {
            continue;
        }
        $url = wp_get_attachment_url((int) $font['file_id']);
        if (!$url) {
            continue;
        }
        $ext = strtolower(pathinfo(parse_url($url, PHP_URL_PATH), PATHINFO_EXTENSION));
        $format = ['woff2' => 'woff2', 'woff' => 'woff', 'ttf' => 'truetype', 'otf' => 'opentype'][$ext] ?? null;
        if (!$format) {
            continue;
        }
        $css .= sprintf(
            "@font-face{font-family:%s;src:url('%s') format('%s');font-weight:%d;font-style:%s;font-display:swap;}\n",
            sg_css_family($font['family']),
            esc_url_raw($url),
            $format,
            (int) ($font['weight'] ?: 400),
            ($font['style'] ?? '') === 'italic' ? 'italic' : 'normal'
        );
    }
    return $css;
}

/* ── Self-hosting Google Fonts (privacy) ─────────────────────────────────
|
| Loading fonts straight from fonts.googleapis.com sends every visitor's IP
| address to Google, which EU courts have ruled needs consent. So when the
| font list is saved, each Google font is downloaded once into
| uploads/sg-fonts/ and served from this site. If a download fails, that
| one font falls back to Google's servers so nothing breaks.
*/

const SG_FONTS_LOCAL_OPTION = 'sg_custom_fonts_local'; // [google css url => local @font-face css]

/** Download one Google Fonts stylesheet + its font files; return local CSS or null. */
function sg_localize_google_css(string $url): ?string
{
    $response = wp_remote_get($url, [
        'timeout' => 20,
        // A modern browser UA makes Google serve compact .woff2 files.
        'headers' => ['User-Agent' => 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/124.0 Safari/537.36'],
    ]);
    if (is_wp_error($response) || wp_remote_retrieve_response_code($response) !== 200) {
        return null;
    }
    $css = (string) wp_remote_retrieve_body($response);

    // Dutch only needs latin + latin-ext; skip cyrillic, greek, vietnamese, ...
    preg_match_all('#/\*\s*([a-z-]+)\s*\*/\s*(@font-face\s*\{[^}]*\})#', $css, $m, PREG_SET_ORDER);
    $rules = array_map(fn ($x) => $x[2], array_filter($m, fn ($x) => in_array($x[1], ['latin', 'latin-ext'], true)));
    if (!$rules) {
        preg_match_all('#@font-face\s*\{[^}]*\}#', $css, $all);
        $rules = $all[0];
    }
    if (!$rules) {
        return null;
    }

    $upload = wp_upload_dir();
    $dir = trailingslashit($upload['basedir']) . 'sg-fonts';
    $base = set_url_scheme(trailingslashit($upload['baseurl']) . 'sg-fonts');
    wp_mkdir_p($dir);

    $out = '';
    foreach ($rules as $rule) {
        if (!preg_match('#url\((https://fonts\.gstatic\.com/[^)]+)\)#', $rule, $u)) {
            return null;
        }
        $file = md5($u[1]) . '.' . (pathinfo(parse_url($u[1], PHP_URL_PATH), PATHINFO_EXTENSION) ?: 'woff2');
        if (!file_exists("{$dir}/{$file}")) {
            $font = wp_remote_get($u[1], ['timeout' => 20]);
            if (is_wp_error($font) || wp_remote_retrieve_response_code($font) !== 200) {
                return null;
            }
            file_put_contents("{$dir}/{$file}", wp_remote_retrieve_body($font));
        }
        $out .= str_replace($u[1], "{$base}/{$file}", $rule) . "\n";
    }
    return $out;
}

/** Re-download whenever the font list is saved. */
function sg_refresh_local_google_fonts(): void
{
    $map = [];
    foreach (sg_google_font_urls() as $url) {
        $css = sg_localize_google_css($url);
        if ($css !== null) {
            $map[$url] = $css;
        }
    }
    update_option(SG_FONTS_LOCAL_OPTION, $map, false);
}
add_action('update_option_' . SG_FONTS_OPTION, __NAMESPACE__ . '\\sg_refresh_local_google_fonts');
add_action('add_option_' . SG_FONTS_OPTION, __NAMESPACE__ . '\\sg_refresh_local_google_fonts');

/**
 * Everything needed to load the custom fonts:
 * 'css'   => @font-face rules (self-hosted Google fonts + uploaded files),
 * 'links' => Google stylesheet URLs that could not be self-hosted (fallback).
 */
function sg_custom_fonts_assets(): array
{
    $local = (array) get_option(SG_FONTS_LOCAL_OPTION, []);
    $css = '';
    $links = [];
    foreach (sg_google_font_urls() as $url) {
        if (!empty($local[$url])) {
            $css .= $local[$url];
        } else {
            $links[] = $url;
        }
    }
    return ['css' => $css . sg_uploaded_fonts_css(), 'links' => $links];
}

/* ── Load the fonts: front end ─────────────────────────────────────────── */

add_action('wp_head', function () {
    $assets = sg_custom_fonts_assets();
    foreach ($assets['links'] as $url) {
        printf("<link rel=\"stylesheet\" href=\"%s\">\n", esc_url($url));
    }
    if ($assets['css'] !== '') {
        echo "<style id=\"sg-custom-fonts\">\n{$assets['css']}</style>\n";
    }
}, 20);

/* ── Load the fonts: block editor (its canvas is an iframe, so use editor styles) ── */

add_filter('block_editor_settings_all', function ($settings) {
    $assets = sg_custom_fonts_assets();
    $css = '';
    foreach ($assets['links'] as $url) {
        $css .= "@import url('" . esc_url_raw($url) . "');\n";
    }
    $css .= $assets['css'];
    if ($css !== '') {
        $settings['styles'][] = ['css' => $css];
    }
    return $settings;
});

/* ── Hand the dropdown options to editor.js (works in Vite dev and production) ── */

add_action('enqueue_block_editor_assets', function () {
    wp_add_inline_script(
        'wp-blocks',
        'window.sgFontOptions = ' . wp_json_encode(sg_font_options()) . ';',
        'before'
    );
});

/* ── Allow font uploads (administrators only) ───────────────────────────── */

add_filter('upload_mimes', function ($mimes) {
    if (current_user_can('manage_options')) {
        foreach (SG_FONT_EXTENSIONS as $ext => $mime) {
            $mimes[$ext] = $mime;
        }
    }
    return $mimes;
});

// PHP's fileinfo reports fonts under many different mime types
// (application/octet-stream, font/sfnt, ...), which makes WordPress reject
// them even when the extension is allowed. Trust the extension for admins.
add_filter('wp_check_filetype_and_ext', function ($data, $file, $filename) {
    $ext = strtolower(pathinfo($filename, PATHINFO_EXTENSION));
    if (isset(SG_FONT_EXTENSIONS[$ext]) && current_user_can('manage_options')) {
        $data['ext'] = $ext;
        $data['type'] = SG_FONT_EXTENSIONS[$ext];
        $data['proper_filename'] = $data['proper_filename'] ?? false;
    }
    return $data;
}, 10, 3);

/* ── Settings page ──────────────────────────────────────────────────────── */

/** Clean up the submitted rows before saving. */
function sg_sanitize_fonts($input): array
{
    if (!is_array($input)) {
        return [];
    }
    $clean = [];
    foreach ($input as $row) {
        if (!is_array($row)) {
            continue;
        }
        $family = trim(preg_replace('/[^\p{L}\p{N} \-]/u', '', (string) ($row['family'] ?? '')));
        if ($family === '') {
            continue; // empty row
        }
        $source = ($row['source'] ?? '') === 'upload' ? 'upload' : 'google';
        $fileId = (int) ($row['file_id'] ?? 0);
        if ($source === 'upload') {
            $path = $fileId ? get_attached_file($fileId) : '';
            $ext = strtolower(pathinfo((string) $path, PATHINFO_EXTENSION));
            if (!$path || !isset(SG_FONT_EXTENSIONS[$ext])) {
                add_settings_error(SG_FONTS_OPTION, 'sg_font_file', sprintf(
                    /* translators: %s font family */
                    __('"%s" is niet opgeslagen: kies een .woff2, .woff, .ttf of .otf bestand.', 'sage'),
                    $family
                ));
                continue;
            }
        }
        $fallback = (string) ($row['fallback'] ?? 'serif');
        $weight = (int) ($row['weight'] ?? 400);
        $clean[] = [
            // Key is derived from the family name, so renaming the label never
            // breaks blocks that already use this font.
            'key'      => 'custom-' . sanitize_title($family),
            'label'    => sanitize_text_field((string) ($row['label'] ?? '')),
            'family'   => $family,
            'source'   => $source,
            'variants' => $source === 'google' ? preg_replace('/[^a-z0-9,@;.]/i', '', (string) ($row['variants'] ?? '')) : '',
            'file_id'  => $source === 'upload' ? $fileId : 0,
            'weight'   => $weight >= 100 && $weight <= 900 ? $weight : 400,
            'style'    => ($row['style'] ?? '') === 'italic' ? 'italic' : 'normal',
            'fallback' => isset(SG_FONT_FALLBACKS[$fallback]) ? $fallback : 'serif',
        ];
    }
    return $clean;
}

add_action('admin_init', function () {
    register_setting('sg_fonts', SG_FONTS_OPTION, [
        'type' => 'array',
        'default' => [],
        'sanitize_callback' => __NAMESPACE__ . '\\sg_sanitize_fonts',
    ]);
});

add_action('admin_menu', function () {
    $hook = add_theme_page(
        __('Lettertypen', 'sage'),
        __('Lettertypen', 'sage'),
        'manage_options',
        'sg-fonts',
        __NAMESPACE__ . '\\sg_render_fonts_page'
    );

    // Media picker + live previews only on this page.
    add_action("admin_enqueue_scripts", function ($current) use ($hook) {
        if ($current !== $hook) {
            return;
        }
        wp_enqueue_media();
        $assets = sg_custom_fonts_assets();
        foreach ($assets['links'] as $i => $url) {
            wp_enqueue_style("sg-font-preview-{$i}", $url, [], null);
        }
        wp_register_style('sg-fonts-admin', false);
        wp_enqueue_style('sg-fonts-admin');
        wp_add_inline_style('sg-fonts-admin', $assets['css'] . '
            .sg-fonts-table td{vertical-align:top}
            .sg-fonts-table input[type=text]{width:100%}
            .sg-font-preview{font-size:26px;line-height:1.25;padding:4px 0}
            .sg-font-file-name{display:block;margin-top:4px;color:#646970}
            .sg-fonts-table .sg-upload-only,.sg-fonts-table .sg-google-only{margin-top:6px}
        ');
    });
});

/** One editable row (also used, with empty values, as the template for new rows). */
function sg_render_font_row($index, array $font = []): void
{
    $name = fn ($field) => esc_attr(SG_FONTS_OPTION . "[{$index}][{$field}]");
    $source = $font['source'] ?? 'google';
    $fileId = (int) ($font['file_id'] ?? 0);
    $fileName = $fileId ? basename((string) get_attached_file($fileId)) : '';
    $family = $font['family'] ?? '';
    ?>
    <tr class="sg-font-row" data-source="<?php echo esc_attr($source); ?>">
      <td>
        <input type="text" name="<?php echo $name('family'); ?>" value="<?php echo esc_attr($family); ?>" placeholder="Playfair Display" class="sg-font-family" />
        <p class="description"><?php esc_html_e('Exacte naam van het lettertype', 'sage'); ?></p>
      </td>
      <td>
        <input type="text" name="<?php echo $name('label'); ?>" value="<?php echo esc_attr($font['label'] ?? ''); ?>" placeholder="<?php esc_attr_e('Bijv. Koppen (Playfair)', 'sage'); ?>" />
        <p class="description"><?php esc_html_e('Naam in de keuzelijst (optioneel)', 'sage'); ?></p>
      </td>
      <td>
        <select name="<?php echo $name('source'); ?>" class="sg-font-source">
          <option value="google" <?php selected($source, 'google'); ?>>Google Fonts</option>
          <option value="upload" <?php selected($source, 'upload'); ?>><?php esc_html_e('Eigen bestand', 'sage'); ?></option>
        </select>
        <div class="sg-google-only">
          <input type="text" name="<?php echo $name('variants'); ?>" value="<?php echo esc_attr($font['variants'] ?? ''); ?>" placeholder="ital,wght@0,400;0,700;1,400" />
          <p class="description"><?php esc_html_e('Varianten (optioneel, leeg = normaal gewicht)', 'sage'); ?></p>
        </div>
        <div class="sg-upload-only">
          <input type="hidden" name="<?php echo $name('file_id'); ?>" value="<?php echo $fileId ?: ''; ?>" class="sg-font-file-id" />
          <button type="button" class="button sg-font-pick"><?php esc_html_e('Kies bestand…', 'sage'); ?></button>
          <span class="sg-font-file-name"><?php echo esc_html($fileName ?: __('Nog geen bestand (.woff2, .woff, .ttf, .otf)', 'sage')); ?></span>
          <p>
            <select name="<?php echo $name('weight'); ?>">
              <?php foreach ([100, 200, 300, 400, 500, 600, 700, 800, 900] as $w): ?>
                <option value="<?php echo $w; ?>" <?php selected((int) ($font['weight'] ?? 400), $w); ?>><?php echo $w; ?></option>
              <?php endforeach; ?>
            </select>
            <select name="<?php echo $name('style'); ?>">
              <option value="normal" <?php selected($font['style'] ?? 'normal', 'normal'); ?>><?php esc_html_e('Normaal', 'sage'); ?></option>
              <option value="italic" <?php selected($font['style'] ?? 'normal', 'italic'); ?>><?php esc_html_e('Cursief', 'sage'); ?></option>
            </select>
          </p>
        </div>
      </td>
      <td>
        <select name="<?php echo $name('fallback'); ?>">
          <?php foreach (SG_FONT_FALLBACKS as $value => $label): ?>
            <option value="<?php echo esc_attr($value); ?>" <?php selected($font['fallback'] ?? 'serif', $value); ?>><?php echo esc_html($label); ?></option>
          <?php endforeach; ?>
        </select>
        <p class="description"><?php esc_html_e('Als het lettertype niet laadt', 'sage'); ?></p>
      </td>
      <td>
        <div class="sg-font-preview" style="font-family: <?php echo esc_attr($family ? sg_css_family($family) . ', ' . ($font['fallback'] ?? 'serif') : 'inherit'); ?>;">
          Kleine handjes, gekke snoetjes
        </div>
      </td>
      <td><button type="button" class="button-link-delete sg-font-remove"><?php esc_html_e('Verwijderen', 'sage'); ?></button></td>
    </tr>
    <?php
}

function sg_render_fonts_page(): void
{
    $fonts = sg_custom_fonts();
    ?>
    <div class="wrap">
      <h1><?php esc_html_e('Lettertypen', 'sage'); ?></h1>
      <p><?php esc_html_e('Voeg eigen lettertypen toe. Ze verschijnen daarna in het "Lettertype"-menu van elk block (en in het Quote-paneel), en worden automatisch geladen op de website.', 'sage'); ?></p>
      <p class="description">
        <?php
        printf(
            /* translators: %s link to Google Fonts */
            esc_html__('Google Fonts: zoek een lettertype op %s en typ de naam precies over, bijvoorbeeld "Playfair Display". Eigen bestand: upload een .woff2 (aanbevolen), .woff, .ttf of .otf. Voor vet of cursief voeg je een extra regel toe met dezelfde naam en een ander bestand.', 'sage'),
            '<a href="https://fonts.google.com" target="_blank" rel="noopener">fonts.google.com</a>'
        );
        ?>
      </p>

      <?php
      // Theme pages don't print the "Instellingen opgeslagen" notice on their own.
      settings_errors(SG_FONTS_OPTION);
      if (!empty($_GET['settings-updated']) && !get_settings_errors(SG_FONTS_OPTION)) {
          echo '<div class="notice notice-success is-dismissible"><p>' . esc_html__('Lettertypen opgeslagen.', 'sage') . '</p></div>';
      }
      ?>

      <form method="post" action="options.php">
        <?php settings_fields('sg_fonts'); ?>
        <table class="widefat striped sg-fonts-table">
          <thead>
            <tr>
              <th style="width:16%"><?php esc_html_e('Lettertype', 'sage'); ?></th>
              <th style="width:16%"><?php esc_html_e('Label', 'sage'); ?></th>
              <th style="width:22%"><?php esc_html_e('Bron', 'sage'); ?></th>
              <th style="width:13%"><?php esc_html_e('Reserve', 'sage'); ?></th>
              <th><?php esc_html_e('Voorbeeld', 'sage'); ?></th>
              <th style="width:7%"></th>
            </tr>
          </thead>
          <tbody id="sg-font-rows">
            <?php foreach ($fonts as $i => $font) {
                sg_render_font_row($i, $font);
            } ?>
          </tbody>
        </table>
        <p><button type="button" class="button" id="sg-font-add">+ <?php esc_html_e('Lettertype toevoegen', 'sage'); ?></button></p>

        <h2><?php esc_html_e('Standaard lettertypen van het thema', 'sage'); ?></h2>
        <p class="description"><?php esc_html_e('Deze zijn altijd beschikbaar en kun je hier niet verwijderen.', 'sage'); ?></p>
        <ul>
          <?php foreach (sg_builtin_fonts() as $font): ?>
            <?php if (!empty($font[2])) continue; ?>
            <li style="font-family: <?php echo esc_attr(str_replace(['var(--script)', 'var(--sans)'], ["'Great Vibes', cursive", "'Montserrat', sans-serif"], $font[1])); ?>; font-size:18px;"><?php echo esc_html($font[0]); ?></li>
          <?php endforeach; ?>
        </ul>

        <?php submit_button(__('Lettertypen opslaan', 'sage')); ?>
      </form>

      <template id="sg-font-row-template"><?php sg_render_font_row('__INDEX__'); ?></template>
    </div>

    <script>
    (function () {
      var rows = document.getElementById('sg-font-rows');
      var tpl = document.getElementById('sg-font-row-template');
      var next = <?php echo (int) count($fonts); ?>;

      function sync(row) {
        var source = row.querySelector('.sg-font-source').value;
        row.querySelector('.sg-google-only').style.display = source === 'google' ? '' : 'none';
        row.querySelector('.sg-upload-only').style.display = source === 'upload' ? '' : 'none';
      }

      function wire(row) {
        sync(row);
        row.querySelector('.sg-font-source').addEventListener('change', function () { sync(row); });
        row.querySelector('.sg-font-remove').addEventListener('click', function () { row.remove(); });
        row.querySelector('.sg-font-family').addEventListener('input', function (e) {
          row.querySelector('.sg-font-preview').style.fontFamily = e.target.value ? "'" + e.target.value + "', inherit" : 'inherit';
        });
        row.querySelector('.sg-font-pick').addEventListener('click', function () {
          var frame = wp.media({ title: 'Kies een lettertypebestand', button: { text: 'Gebruik dit bestand' }, multiple: false });
          frame.on('select', function () {
            var file = frame.state().get('selection').first().toJSON();
            row.querySelector('.sg-font-file-id').value = file.id;
            row.querySelector('.sg-font-file-name').textContent = file.filename;
          });
          frame.open();
        });
      }

      rows.querySelectorAll('.sg-font-row').forEach(wire);

      document.getElementById('sg-font-add').addEventListener('click', function () {
        var html = tpl.innerHTML.split('__INDEX__').join(String(next++));
        var holder = document.createElement('tbody');
        holder.innerHTML = html;
        var row = holder.firstElementChild;
        rows.appendChild(row);
        wire(row);
        row.querySelector('.sg-font-family').focus();
      });
    })();
    </script>
    <?php
}
