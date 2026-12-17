<?php

namespace StudioGlimlach\Appointments;

use WP_REST_Request;
use WP_REST_Response;

final class RestController
{
    private const MAX_DATES = 3;
    private const RATE_LIMIT = 5;
    private const RATE_WINDOW = HOUR_IN_SECONDS;

    public static function boot(): void
    {
        add_action('rest_api_init', [self::class, 'registerRoutes']);
    }

    public static function registerRoutes(): void
    {
        register_rest_route('sg/v1', '/appointment', [
            'methods' => 'POST',
            'callback' => [self::class, 'store'],
            'permission_callback' => '__return_true',
        ]);
    }

    public static function store(WP_REST_Request $request): WP_REST_Response
    {
        $params = $request->get_json_params() ?: $request->get_body_params();

        if (! empty($params['website'])) {
            return new WP_REST_Response(['message' => 'Success'], 201);
        }

        if (self::isRateLimited()) {
            return new WP_REST_Response(['message' => 'Te veel aanvragen. Probeer het later opnieuw.'], 429);
        }

        $data = self::validate($params);
        if (isset($data['errors'])) {
            return new WP_REST_Response(['message' => 'Ongeldige aanvraag', 'errors' => $data['errors']], 422);
        }

        $id = Repository::create($data);
        if (! $id) {
            error_log('[sg-appointments] Failed to store appointment: ' . $GLOBALS['wpdb']->last_error);

            return new WP_REST_Response(['message' => 'Opslaan mislukt'], 500);
        }

        self::hitRateLimit();
        do_action('sg_appointments_created', $id);

        return new WP_REST_Response(['message' => 'Success'], 201);
    }

    private static function validate(array $params): array
    {
        $errors = [];

        $typeLabel = self::clean(html_entity_decode((string) ($params['typeLabel'] ?? ''), ENT_QUOTES), 100);
        $type = $typeLabel !== '' ? $typeLabel : self::typeLabelFromId(self::clean($params['type'] ?? '', 100));
        $name = self::clean($params['name'] ?? '', 190);
        $email = sanitize_email((string) ($params['email'] ?? ''));
        $phone = self::clean($params['phone'] ?? '', 50);
        $discountCode = self::clean($params['discountCode'] ?? '', 50);
        $message = mb_substr(sanitize_textarea_field((string) ($params['note'] ?? '')), 0, 5000);
        // The form asks for one preferred month ("2027-03"); it is stored in
        // the same preferred_dates list that used to hold up to three dates.
        $month = self::validMonth((string) ($params['month'] ?? ''));
        $dates = $month !== '' ? [$month] : self::validDates((array) ($params['dates'] ?? [$params['date'] ?? '']));

        if ($type === '') {
            $errors['type'] = 'Kies een type shoot.';
        }
        if (! $dates) {
            $errors['month'] = 'Kies een voorkeursmaand.';
        }
        if ($name === '') {
            $errors['name'] = 'Vul je naam in.';
        }
        if (! is_email($email)) {
            $errors['email'] = 'Vul een geldig e-mailadres in.';
        }

        if ($errors) {
            return ['errors' => $errors];
        }

        return [
            'shoot_type' => $type,
            'preferred_dates' => $dates,
            'name' => $name,
            'email' => $email,
            'phone' => $phone,
            'discount_code' => $discountCode,
            'message' => $message,
        ];
    }

    private static function validDates(array $input): array
    {
        $today = wp_date('Y-m-d');
        $dates = [];

        foreach ($input as $value) {
            $value = is_string($value) ? trim($value) : '';
            $parsed = \DateTimeImmutable::createFromFormat('!Y-m-d', $value);

            if ($parsed && $parsed->format('Y-m-d') === $value && $value >= $today) {
                $dates[$value] = $value;
            }
        }

        return array_slice(array_values($dates), 0, self::MAX_DATES);
    }

    /** "YYYY-MM", from this month up to two years ahead; '' otherwise. */
    private static function validMonth(string $value): string
    {
        $value = trim($value);
        if (! preg_match('/^\d{4}-(0[1-9]|1[0-2])$/', $value)) {
            return '';
        }
        $thisMonth = wp_date('Y-m');
        $limit = wp_date('Y-m', strtotime('+24 months'));

        return ($value >= $thisMonth && $value <= $limit) ? $value : '';
    }

    public static function typeLabelFromId(string $id): string
    {
        $known = [
            'newborn' => 'Newborn',
            'baby' => 'Baby & sitter',
            'gezin' => 'Gezinsshoot',
            'verjaardag' => 'Eerste verjaardag',
            'zwanger' => 'Zwangerschap',
            'koppel' => 'Koppel',
        ];

        return $known[$id] ?? ucfirst(str_replace(['-', '_'], ' ', $id));
    }

    private static function clean(mixed $value, int $max): string
    {
        return is_scalar($value) ? mb_substr(sanitize_text_field((string) $value), 0, $max) : '';
    }

    private static function rateLimitKey(): string
    {
        $forwarded = explode(',', (string) ($_SERVER['HTTP_X_FORWARDED_FOR'] ?? ''));
        $ip = trim((string) end($forwarded)) ?: ($_SERVER['REMOTE_ADDR'] ?? 'unknown');

        return 'sg_appt_rl_' . hash_hmac('sha256', $ip, wp_salt('nonce'));
    }

    private static function isRateLimited(): bool
    {
        return (int) get_transient(self::rateLimitKey()) >= self::RATE_LIMIT;
    }

    private static function hitRateLimit(): void
    {
        $key = self::rateLimitKey();
        set_transient($key, (int) get_transient($key) + 1, self::RATE_WINDOW);
    }
}
