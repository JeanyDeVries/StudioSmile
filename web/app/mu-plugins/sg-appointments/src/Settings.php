<?php

namespace StudioGlimlach\Appointments;

final class Settings
{
    public const OPTION = 'sg_appointments_settings';

    public static function all(): array
    {
        return wp_parse_args(get_option(self::OPTION, []), [
            'notify_email' => get_option('admin_email'),
            'send_client_receipt' => true,
        ]);
    }

    public static function get(string $key): mixed
    {
        return self::all()[$key] ?? null;
    }

    public static function save(array $input): void
    {
        $notify = array_filter(array_map('trim', explode(',', (string) ($input['notify_email'] ?? ''))), 'is_email');

        update_option(self::OPTION, [
            'notify_email' => implode(', ', $notify) ?: get_option('admin_email'),
            'send_client_receipt' => ! empty($input['send_client_receipt']),
        ], false);
    }

    public static function notifyRecipients(): array
    {
        return array_filter(array_map('trim', explode(',', (string) self::get('notify_email'))), 'is_email');
    }
}
