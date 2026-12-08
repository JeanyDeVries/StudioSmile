<?php

/**
 * Site-wide "Contact" button (bottom-right, every page) and the popup
 * form behind it — see resources/views/layouts/app.blade.php for the
 * markup and resources/js/app.js for the modal/submit behaviour.
 *
 * This file registers the REST endpoint the form submits to.
 */

namespace App;

use WP_REST_Request;
use WP_REST_Response;

add_action('rest_api_init', function () {
    register_rest_route('sg/v1', '/contact', [
        'methods'             => 'POST',
        'callback'            => __NAMESPACE__ . '\\rest_submit_contact_form',
        'permission_callback' => '__return_true',
    ]);

    register_rest_route('sg/v1', '/shoot-types', [
        'methods'             => 'GET',
        'callback'            => __NAMESPACE__ . '\\rest_get_shoot_types',
        'permission_callback' => '__return_true',
    ]);
});

/**
 * The planner (booking modal) always asks the server for the current shoot
 * types instead of relying on markup from the Appointment block — the
 * block isn't placed on every page, so this is the one source that's
 * guaranteed to be there and to match the Price Overview block's packages.
 */
function rest_get_shoot_types(): WP_REST_Response
{
    $shootTypes = array_map(function ($pkg) {
        return [
            'id'    => sanitize_title($pkg['name'] ?? ''),
            'label' => $pkg['name'] ?? '',
            'sub'   => $pkg['sub'] ?? '',
        ];
    }, sg_get_price_packages());

    return new WP_REST_Response($shootTypes, 200);
}

function rest_submit_contact_form(WP_REST_Request $request): WP_REST_Response
{
    // Honeypot: a real visitor never fills this hidden field in.
    if (!empty($request->get_param('website'))) {
        return new WP_REST_Response(['success' => true], 200);
    }

    $naam   = sanitize_text_field((string) $request->get_param('naam'));
    $email  = sanitize_email((string) $request->get_param('email'));
    $nummer = sanitize_text_field((string) $request->get_param('nummer'));
    $vraag  = sanitize_textarea_field((string) $request->get_param('vraag'));

    $errors = [];
    if ($naam === '') {
        $errors['naam'] = 'Vul je naam in.';
    }
    if ($email === '' || !is_email($email)) {
        $errors['email'] = 'Vul een geldig e-mailadres in.';
    }
    if ($vraag === '') {
        $errors['vraag'] = 'Vul je vraag in.';
    }

    if (!empty($errors)) {
        return new WP_REST_Response(['success' => false, 'errors' => $errors], 422);
    }

    // Send to the same inbox(es) the appointment/booking system notifies —
    // configurable under the "sg-appointments" settings page — falling
    // back to the site's admin email if that plugin isn't active.
    $to = class_exists(\StudioGlimlach\Appointments\Settings::class)
        ? \StudioGlimlach\Appointments\Settings::notifyRecipients()
        : [];
    if (empty($to)) {
        $to = [get_option('admin_email')];
    }

    $subject = sprintf('Nieuw contactformulier van %s', $naam);
    $body    = implode("\n", [
        "Naam: {$naam}",
        "E-mail: {$email}",
        'Telefoonnummer: ' . ($nummer !== '' ? $nummer : '—'),
        '',
        'Vraag:',
        $vraag,
    ]);
    $headers = ["Reply-To: {$naam} <{$email}>"];

    $sent = wp_mail($to, $subject, $body, $headers);

    if (!$sent) {
        return new WP_REST_Response([
            'success' => false,
            'errors'  => ['_general' => 'Versturen is niet gelukt. Probeer het later opnieuw.'],
        ], 500);
    }

    return new WP_REST_Response(['success' => true], 200);
}
