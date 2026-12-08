<?php

namespace App;

const SG_SHOW_PLACEHOLDERS_OPTION = 'sg_show_image_placeholders';

/**
 * Adds a toggle to Settings → Media for whether an empty image slot in one
 * of the theme's blocks (portfolio, about, blog cards, ...) should show an
 * automatic colored filler shape, or just stay empty. Off by default.
 */
add_action('admin_init', function () {
    register_setting('media', SG_SHOW_PLACEHOLDERS_OPTION, [
        'type' => 'boolean',
        'default' => false,
        'sanitize_callback' => fn ($value) => !empty($value),
    ]);

    add_settings_section(
        'sg_image_settings',
        __('Studio Glimlach', 'sage'),
        function () {
            echo '<p>' . esc_html__('Instellingen voor de eigen blocks van het thema.', 'sage') . '</p>';
        },
        'media'
    );

    add_settings_field(
        SG_SHOW_PLACEHOLDERS_OPTION,
        __('Lege afbeeldingen', 'sage'),
        function () {
            printf(
                '<label><input type="checkbox" name="%1$s" value="1" %2$s /> %3$s</label>',
                esc_attr(SG_SHOW_PLACEHOLDERS_OPTION),
                checked(sg_show_image_placeholders(), true, false),
                esc_html__('Vul een leeg afbeeldingsslot in een block automatisch met een gekleurd vlak.', 'sage')
            );
        },
        'media',
        'sg_image_settings'
    );
});

/**
 * Whether an empty image slot in a block should show an automatic colored
 * filler. Off by default — an empty slot just stays empty until a real
 * image is added.
 */
function sg_show_image_placeholders(): bool
{
    return (bool) get_option(SG_SHOW_PLACEHOLDERS_OPTION, false);
}
