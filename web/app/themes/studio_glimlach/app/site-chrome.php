<?php

namespace App;

/*
|--------------------------------------------------------------------------
| Site-wide navigation bar & footer — Weergave → Navigatiebalk / Footer
|--------------------------------------------------------------------------
|
| The navigation bar and footer used to be blocks that had to be placed (and
| kept in sync) on every single page. They are now configured once on two
| settings pages and rendered by the layout on every page, the 404 page
| included. Defaults come from the same block-attributes.json the old blocks
| used, so the look is unchanged until something is edited.
|
| Each page is described by a small schema (sections → fields); the same
| schema drives the form, the sanitising and the defaults.
|
*/

const SG_NAV_OPTION    = 'sg_nav_settings';
const SG_FOOTER_OPTION = 'sg_footer_settings';

/** Attribute defaults of one of the theme's blocks (resources/js/block-attributes.json). */
function sg_block_defaults(string $block): array
{
    static $definitions = null;
    if ($definitions === null) {
        $definitions = json_decode((string) file_get_contents(get_theme_file_path('resources/js/block-attributes.json')), true) ?: [];
    }
    $defaults = [];
    foreach ($definitions[$block] ?? [] as $name => $schema) {
        if (array_key_exists('default', $schema)) {
            $defaults[$name] = $schema['default'];
        }
    }
    return $defaults;
}

/* ── Schemas ────────────────────────────────────────────────────────────── */

function sg_nav_schema(): array
{
    return [
        'Indeling' => [
            'layout' => ['type' => 'select', 'label' => 'Indeling', 'default' => 'center', 'options' => [
                'center' => 'Logo in het midden, links en rechts menu-items',
                'left'   => 'Logo links, menu rechts',
            ], 'help' => 'Bij "logo in het midden" kies je per menu-item of het links of rechts van het logo staat.'],
        ],
        'Logo' => [
            'logoId'     => ['type' => 'image', 'label' => 'Logo', 'help' => 'Leeg = het Studio Smile-logo van het thema.'],
            'logoHeight' => ['type' => 'number', 'label' => 'Hoogte logo (px)', 'default' => 96, 'min' => 24, 'max' => 200],
            'fontFamily' => ['type' => 'font', 'label' => 'Lettertype tekstlogo', 'help' => 'Alleen gebruikt als er geen logo-afbeelding is: dan staat de sitenaam er als tekst.'],
            'fontSize'   => ['type' => 'number', 'label' => 'Lettergrootte tekstlogo (px)', 'help' => 'Leeg = standaard.'],
        ],
        'Kleuren' => [
            'backgroundColor' => ['type' => 'color', 'label' => 'Achtergrond'],
            'textColor'       => ['type' => 'color', 'label' => 'Tekst en links'],
        ],
        'Menu-items' => [
            'navItems'       => ['type' => 'repeater', 'label' => 'Links', 'add' => 'Link toevoegen', 'fields' => [
                'label'  => ['type' => 'text', 'label' => 'Tekst'],
                'url'    => ['type' => 'url', 'label' => 'URL', 'placeholder' => '/portfolio/ of /#over'],
                'side'   => ['type' => 'select', 'label' => 'Kant van het logo', 'options' => ['left' => 'Links', 'right' => 'Rechts']],
                'newTab' => ['type' => 'checkbox', 'label' => 'Nieuw tabblad'],
            ]],
            'linkFontFamily' => ['type' => 'font', 'label' => 'Lettertype menu-items'],
            'linkFontSize'   => ['type' => 'number', 'label' => 'Lettergrootte menu-items (px)', 'help' => 'Leeg = standaard.'],
        ],
        'Knop rechts' => [
            'ctaText'      => ['type' => 'text', 'label' => 'Tekst'],
            'ctaIsBooking' => ['type' => 'checkbox', 'label' => 'Opent het boekingsformulier', 'help' => 'Uit = de knop gaat naar de URL hieronder.'],
            'ctaUrl'       => ['type' => 'url', 'label' => 'URL (als de knop niet het boekingsformulier opent)'],
            'ctaStyle'     => ['type' => 'select', 'label' => 'Stijl', 'default' => 'outline', 'options' => [
                'outline' => 'Omlijnd (kader)',
                'solid'   => 'Gevuld',
            ]],
        ],
    ];
}

function sg_footer_schema(): array
{
    $platforms = ['instagram' => 'Instagram', 'tiktok' => 'TikTok', 'facebook' => 'Facebook', 'pinterest' => 'Pinterest'];
    return [
        'Studio' => [
            'studioName' => ['type' => 'text', 'label' => 'Naam (gewone letter)'],
            'scriptName' => ['type' => 'text', 'label' => 'Naam (handschrift)'],
            'tagline'    => ['type' => 'textarea', 'label' => 'Korte omschrijving'],
            'fontFamily' => ['type' => 'font', 'label' => 'Lettertype naam'],
            'fontSize'   => ['type' => 'number', 'label' => 'Lettergrootte naam (px)', 'help' => 'Leeg = standaard.'],
        ],
        'Kleuren' => [
            'backgroundColor' => ['type' => 'color', 'label' => 'Achtergrond'],
            'textColor'       => ['type' => 'color', 'label' => 'Tekst'],
        ],
        'Contactgegevens' => [
            'email'   => ['type' => 'text', 'label' => 'E-mailadres'],
            'phone'   => ['type' => 'text', 'label' => 'Telefoonnummer'],
            'whatsapp' => ['type' => 'text', 'label' => 'WhatsApp-nummer', 'help' => 'Opent een WhatsApp-gesprek. Leeg = geen WhatsApp-link.'],
            'street'  => ['type' => 'text', 'label' => 'Straat en huisnummer', 'help' => 'Leeg laten als je geen adres wilt tonen.'],
            'zip'     => ['type' => 'text', 'label' => 'Postcode'],
            'city'    => ['type' => 'text', 'label' => 'Plaats'],
            'country' => ['type' => 'text', 'label' => 'Land'],
        ],
        'Kolomtitels' => [
            'menuLabel'     => ['type' => 'text', 'label' => 'Menu'],
            'contactLabel'  => ['type' => 'text', 'label' => 'Contact'],
            'locationLabel' => ['type' => 'text', 'label' => 'Locatie'],
            'socialsLabel'  => ['type' => 'text', 'label' => 'Social media'],
        ],
        'Menu' => [
            'navItems' => ['type' => 'repeater', 'label' => 'Links', 'add' => 'Link toevoegen', 'fields' => [
                'label'  => ['type' => 'text', 'label' => 'Tekst'],
                'url'    => ['type' => 'url', 'label' => 'URL'],
                'newTab' => ['type' => 'checkbox', 'label' => 'Nieuw tabblad'],
            ]],
        ],
        'Social media' => [
            'socials' => ['type' => 'repeater', 'label' => 'Accounts', 'add' => 'Account toevoegen', 'fields' => [
                'platform' => ['type' => 'select', 'label' => 'Platform', 'options' => $platforms],
                'label'    => ['type' => 'text', 'label' => 'Naam'],
                'handle'   => ['type' => 'text', 'label' => 'Gebruikersnaam', 'placeholder' => '@fotostudiosmile'],
                'url'      => ['type' => 'url', 'label' => 'URL'],
            ]],
        ],
        'Onderbalk' => [
            'kvk'         => ['type' => 'text', 'label' => 'KvK-nummer', 'placeholder' => 'KvK 12345678'],
            'copyTagline' => ['type' => 'text', 'label' => 'Tekst rechts'],
            'legalLinks'  => ['type' => 'repeater', 'label' => 'Juridische links', 'add' => 'Link toevoegen', 'default' => [], 'fields' => [
                'label' => ['type' => 'text', 'label' => 'Tekst', 'placeholder' => 'Privacyverklaring'],
                'url'   => ['type' => 'url', 'label' => 'URL'],
            ]],
        ],
    ];
}

/* ── Reading settings ───────────────────────────────────────────────────── */

function sg_schema_defaults(array $schema, array $blockDefaults): array
{
    $defaults = [];
    foreach ($schema as $fields) {
        foreach ($fields as $key => $field) {
            $defaults[$key] = $field['default'] ?? $blockDefaults[$key] ?? ($field['type'] === 'repeater' ? [] : '');
        }
    }
    return $defaults;
}

function sg_nav_settings(): array
{
    $s = array_replace(
        sg_schema_defaults(sg_nav_schema(), sg_block_defaults('sg/navigation')),
        (array) get_option(SG_NAV_OPTION, [])
    );
    $s['logoUrl'] = !empty($s['logoId']) ? (string) wp_get_attachment_url((int) $s['logoId']) : '';
    return $s;
}

function sg_footer_settings(): array
{
    return array_replace(
        sg_schema_defaults(sg_footer_schema(), sg_block_defaults('sg/footer')),
        (array) get_option(SG_FOOTER_OPTION, [])
    );
}

/* ── Sanitising ─────────────────────────────────────────────────────────── */

function sg_sanitize_field(array $field, $value)
{
    switch ($field['type']) {
        case 'checkbox':
            return !empty($value);
        case 'number':
            return ($value === '' || $value === null) ? 0 : max((int) ($field['min'] ?? 0), min((int) ($field['max'] ?? 9999), (int) $value));
        case 'image':
            return (int) $value;
        case 'textarea':
            return sanitize_textarea_field((string) $value);
        case 'url':
            $value = trim((string) $value);
            // Relative links (/#over, /portfolio/) and mailto:/tel: are fine.
            return $value === '' ? '' : esc_url_raw($value, ['http', 'https', 'mailto', 'tel']);
        case 'color':
            $value = trim((string) $value);
            return preg_match('/^(#[0-9a-f]{3,8}|rgba?\([0-9.,\s%]+\)|transparent)$/i', $value) ? $value : '';
        case 'font':
            return array_key_exists((string) $value, sg_font_family_map()) ? (string) $value : '';
        case 'select':
            return array_key_exists((string) $value, $field['options']) ? (string) $value : (string) array_key_first($field['options']);
        case 'repeater':
            $rows = [];
            foreach ((array) $value as $row) {
                if (!is_array($row)) continue;
                $clean = [];
                foreach ($field['fields'] as $sub => $subField) {
                    $clean[$sub] = sg_sanitize_field($subField, $row[$sub] ?? '');
                }
                // Skip rows that were left completely empty.
                if (implode('', array_map(fn ($v) => is_bool($v) ? '' : (string) $v, $clean)) !== '') {
                    $rows[] = $clean;
                }
            }
            return $rows;
        default:
            return sanitize_text_field((string) $value);
    }
}

function sg_sanitize_by_schema(array $schema, $input): array
{
    $clean = [];
    foreach ($schema as $fields) {
        foreach ($fields as $key => $field) {
            $clean[$key] = sg_sanitize_field($field, is_array($input) ? ($input[$key] ?? null) : null);
        }
    }
    return $clean;
}

/* ── Admin pages ────────────────────────────────────────────────────────── */

function sg_chrome_pages(): array
{
    return [
        'sg-navigation' => ['title' => 'Navigatiebalk', 'option' => SG_NAV_OPTION, 'schema' => 'App\\sg_nav_schema', 'values' => 'App\\sg_nav_settings',
            'intro' => 'De navigatiebalk bovenaan elke pagina. Wijzigingen gelden meteen voor de hele site.'],
        'sg-footer'     => ['title' => 'Footer', 'option' => SG_FOOTER_OPTION, 'schema' => 'App\\sg_footer_schema', 'values' => 'App\\sg_footer_settings',
            'intro' => 'De footer onderaan elke pagina. Wijzigingen gelden meteen voor de hele site.'],
    ];
}

add_action('admin_init', function () {
    foreach (sg_chrome_pages() as $page) {
        $schema = $page['schema'];
        register_setting($page['option'], $page['option'], [
            'type' => 'array',
            'sanitize_callback' => fn ($input) => sg_sanitize_by_schema($schema(), $input),
        ]);
    }
});

add_action('admin_menu', function () {
    foreach (sg_chrome_pages() as $slug => $page) {
        $hook = add_theme_page($page['title'], $page['title'], 'edit_theme_options', $slug, fn () => sg_render_chrome_page($slug));
        add_action('admin_enqueue_scripts', function ($current) use ($hook) {
            if ($current !== $hook) return;
            wp_enqueue_media();
            wp_enqueue_style('wp-color-picker');
            wp_enqueue_script('wp-color-picker');
        });
    }
});

function sg_field_name(string $option, string $path): string
{
    return $option . '[' . str_replace('.', '][', $path) . ']';
}

/** Render one input. $path is "key" or "repeater.index.sub". */
function sg_render_field(string $option, string $path, array $field, $value): void
{
    $name = esc_attr(sg_field_name($option, $path));
    $placeholder = isset($field['placeholder']) ? ' placeholder="' . esc_attr($field['placeholder']) . '"' : '';

    switch ($field['type']) {
        case 'textarea':
            printf('<textarea name="%s" rows="3" class="large-text">%s</textarea>', $name, esc_textarea((string) $value));
            break;
        case 'checkbox':
            printf('<label><input type="checkbox" name="%s" value="1" %s /> %s</label>', $name, checked(!empty($value), true, false), esc_html($field['label']));
            break;
        case 'number':
            printf('<input type="number" name="%s" value="%s" min="%d" max="%d" placeholder="Standaard" style="width:110px" />',
                $name, $value ? esc_attr((string) $value) : '', (int) ($field['min'] ?? 0), (int) ($field['max'] ?? 9999));
            break;
        case 'color':
            printf('<input type="text" name="%s" value="%s" class="sg-color" />', $name, esc_attr((string) $value));
            break;
        case 'font':
            echo '<select name="' . $name . '">';
            foreach (sg_font_options() as $opt) {
                printf('<option value="%s" %s>%s</option>', esc_attr($opt['value']), selected((string) $value, $opt['value'], false), esc_html($opt['label']));
            }
            echo '</select> <a href="' . esc_url(admin_url('themes.php?page=sg-fonts')) . '">Lettertypen beheren</a>';
            break;
        case 'select':
            echo '<select name="' . $name . '">';
            foreach ($field['options'] as $v => $label) {
                printf('<option value="%s" %s>%s</option>', esc_attr($v), selected((string) $value, (string) $v, false), esc_html($label));
            }
            echo '</select>';
            break;
        case 'image':
            $url = $value ? wp_get_attachment_image_url((int) $value, 'medium') : '';
            printf(
                '<div class="sg-image-field"><input type="hidden" name="%s" value="%s" /><img src="%s" alt="" style="max-height:72px;%s" /> <button type="button" class="button sg-image-pick">Kies afbeelding</button> <button type="button" class="button-link-delete sg-image-clear" %s>Verwijderen</button></div>',
                $name, $value ? (int) $value : '', esc_url((string) $url), $url ? '' : 'display:none;', $url ? '' : 'style="display:none"'
            );
            break;
        case 'repeater':
            $rows = is_array($value) ? array_values($value) : [];
            echo '<div class="sg-repeater" data-path="' . esc_attr($path) . '"><table class="widefat striped"><thead><tr>';
            foreach ($field['fields'] as $sub) {
                echo '<th>' . ($sub['type'] === 'checkbox' ? '' : esc_html($sub['label'])) . '</th>';
            }
            echo '<th style="width:110px"></th></tr></thead><tbody>';
            foreach ($rows as $i => $row) {
                sg_render_repeater_row($option, $path, $field, $i, $row);
            }
            echo '</tbody></table><template>';
            sg_render_repeater_row($option, $path, $field, '__i__', []);
            echo '</template><p><button type="button" class="button sg-repeater-add">+ ' . esc_html($field['add'] ?? 'Toevoegen') . '</button></p></div>';
            break;
        default:
            printf('<input type="%s" name="%s" value="%s" class="regular-text"%s />', $field['type'] === 'url' ? 'text' : 'text', $name, esc_attr((string) $value), $placeholder);
    }

    if (!empty($field['help'])) {
        echo '<p class="description">' . esc_html($field['help']) . '</p>';
    }
}

function sg_render_repeater_row(string $option, string $path, array $field, $index, array $row): void
{
    echo '<tr class="sg-repeater-row">';
    foreach ($field['fields'] as $sub => $subField) {
        echo '<td>';
        sg_render_field($option, "{$path}.{$index}.{$sub}", $subField, $row[$sub] ?? ($subField['type'] === 'select' ? array_key_first($subField['options']) : ''));
        echo '</td>';
    }
    echo '<td style="white-space:nowrap"><button type="button" class="button-link sg-row-up" aria-label="Omhoog">↑</button> <button type="button" class="button-link sg-row-down" aria-label="Omlaag">↓</button> <button type="button" class="button-link-delete sg-row-remove">Verwijderen</button></td>';
    echo '</tr>';
}

function sg_render_chrome_page(string $slug): void
{
    $page = sg_chrome_pages()[$slug];
    $schema = ($page['schema'])();
    $values = ($page['values'])();
    ?>
    <div class="wrap sg-chrome-settings">
      <h1><?php echo esc_html($page['title']); ?></h1>
      <p><?php echo esc_html($page['intro']); ?></p>
      <?php if (!empty($_GET['settings-updated'])): ?>
        <div class="notice notice-success is-dismissible"><p><?php esc_html_e('Opgeslagen.', 'sage'); ?></p></div>
      <?php endif; ?>
      <form method="post" action="options.php">
        <?php settings_fields($page['option']); ?>
        <?php foreach ($schema as $section => $fields): ?>
          <h2 class="title"><?php echo esc_html($section); ?></h2>
          <table class="form-table" role="presentation">
            <?php foreach ($fields as $key => $field): ?>
              <?php if ($field['type'] === 'repeater'): ?>
                <?php // Lists of rows get the full width instead of the narrow value column. ?>
                <tr>
                  <td colspan="2" style="padding-left:0">
                    <p style="font-weight:600;margin:0 0 8px"><?php echo esc_html($field['label']); ?></p>
                    <?php sg_render_field($page['option'], $key, $field, $values[$key] ?? ''); ?>
                  </td>
                </tr>
              <?php else: ?>
                <tr>
                  <th scope="row"><?php echo $field['type'] === 'checkbox' ? '' : esc_html($field['label']); ?></th>
                  <td><?php sg_render_field($page['option'], $key, $field, $values[$key] ?? ''); ?></td>
                </tr>
              <?php endif; ?>
            <?php endforeach; ?>
          </table>
        <?php endforeach; ?>
        <?php submit_button(__('Opslaan', 'sage')); ?>
      </form>
    </div>
    <style>
      .sg-chrome-settings .sg-repeater td { vertical-align: middle; }
      .sg-chrome-settings .sg-repeater input[type=text] { width: 100%; }
      .sg-chrome-settings .sg-image-field img { vertical-align: middle; margin-right: 8px; background: #f0f0f1; }
    </style>
    <script>
    jQuery(function ($) {
      var $root = $('.sg-chrome-settings');
      function initColors($scope) { $scope.find('.sg-color').wpColorPicker(); }
      initColors($root);

      // Image fields
      $root.on('click', '.sg-image-pick', function () {
        var $f = $(this).closest('.sg-image-field');
        var frame = wp.media({ title: 'Kies een afbeelding', library: { type: 'image' }, multiple: false });
        frame.on('select', function () {
          var img = frame.state().get('selection').first().toJSON();
          $f.find('input').val(img.id);
          $f.find('img').attr('src', (img.sizes && img.sizes.medium ? img.sizes.medium.url : img.url)).show();
          $f.find('.sg-image-clear').show();
        });
        frame.open();
      });
      $root.on('click', '.sg-image-clear', function () {
        var $f = $(this).closest('.sg-image-field');
        $f.find('input').val(''); $f.find('img').hide(); $(this).hide();
      });

      // Repeaters: add / remove / reorder. Rows are renumbered on submit.
      $root.on('click', '.sg-repeater-add', function () {
        var $rep = $(this).closest('.sg-repeater');
        var html = $rep.children('template').html().split('__i__').join('new' + Date.now());
        var $row = $(html).appendTo($rep.find('> table > tbody'));
        initColors($row);
        $row.find('input[type=text]').first().focus();
      });
      $root.on('click', '.sg-row-remove', function () { $(this).closest('tr').remove(); });
      $root.on('click', '.sg-row-up', function () { var $r = $(this).closest('tr'); $r.prev().before($r); });
      $root.on('click', '.sg-row-down', function () { var $r = $(this).closest('tr'); $r.next().after($r); });

      $root.find('form').on('submit', function () {
        $root.find('.sg-repeater').each(function () {
          $(this).find('> table > tbody > tr').each(function (i) {
            $(this).find('[name]').each(function () {
              this.name = this.name.replace(/\]\[[^\]]+\]\[(?=[^\]]+\]$)/, '][' + i + '][');
            });
          });
        });
      });
    });
    </script>
    <?php
}
