<?php

namespace StudioGlimlach\Appointments;

use PHPMailer\PHPMailer\PHPMailer;

final class Smtp
{
    public static function boot(): void
    {
        add_action('phpmailer_init', [self::class, 'configure'], 99);
        add_filter('wp_mail_from', [self::class, 'fromAddress'], 99);
        add_filter('wp_mail_from_name', [self::class, 'fromName'], 99);
        add_action('wp_mail_failed', [self::class, 'logFailure']);
    }

    public static function config(): array
    {
        $value = static fn(string $name): string => defined($name) ? trim((string) constant($name)) : '';

        $encryption = strtolower($value('SMTP_ENCRYPTION'));

        return [
            'host' => $value('SMTP_HOST'),
            'port' => (int) ($value('SMTP_PORT') ?: 587),
            'username' => $value('SMTP_USERNAME'),
            'password' => $value('SMTP_PASSWORD'),
            'encryption' => in_array($encryption, ['tls', 'ssl'], true) ? $encryption : 'none',
            'from_address' => $value('MAIL_FROM_ADDRESS'),
            'from_name' => $value('MAIL_FROM_NAME'),
        ];
    }

    public static function isConfigured(): bool
    {
        return self::config()['host'] !== '';
    }

    public static function configure(PHPMailer $mailer): void
    {
        $config = self::config();
        if ($config['host'] === '') {
            return;
        }

        $mailer->isSMTP();
        $mailer->Host = $config['host'];
        $mailer->Port = $config['port'];
        $mailer->SMTPAuth = $config['username'] !== '';
        $mailer->Username = $config['username'];
        $mailer->Password = $config['password'];
        $mailer->SMTPSecure = $config['encryption'] === 'none' ? '' : $config['encryption'];
        $mailer->SMTPAutoTLS = $config['encryption'] !== 'none';
        $mailer->Timeout = 15;

        if ($config['from_address'] !== '') {
            $mailer->Sender = $config['from_address'];
        }
    }

    public static function fromAddress(string $address): string
    {
        return self::config()['from_address'] ?: $address;
    }

    public static function fromName(string $name): string
    {
        return self::config()['from_name'] ?: wp_specialchars_decode(get_bloginfo('name'), ENT_QUOTES);
    }

    public static function logFailure(\WP_Error $error): void
    {
        $data = $error->get_error_data();
        $to = is_array($data) && isset($data['to']) ? implode(', ', (array) $data['to']) : 'unknown';

        error_log(sprintf('[sg-appointments] Mail to %s failed: %s', $to, $error->get_error_message()));
        update_option('sg_appointments_last_mail_error', [
            'message' => $error->get_error_message(),
            'to' => $to,
            'time' => time(),
        ], false);
    }
}
