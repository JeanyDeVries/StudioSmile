<?php

namespace StudioGlimlach\Appointments;

final class Mailer
{
    public static function boot(): void
    {
        add_action('sg_appointments_created', [self::class, 'onCreated']);
    }

    public static function onCreated(int $id): void
    {
        $appointment = Repository::find($id);
        if (! $appointment) {
            return;
        }

        self::notifyStudio($appointment);

        if (Settings::get('send_client_receipt')) {
            self::sendClientReceipt($appointment);
        }
    }

    public static function notifyStudio(object $appointment): bool
    {
        $recipients = Settings::notifyRecipients();
        if (! $recipients) {
            return false;
        }

        return self::send(
            $recipients,
            sprintf('Nieuwe shootaanvraag: %s van %s', $appointment->shoot_type, $appointment->name),
            'studio-notification',
            ['appointment' => $appointment, 'adminUrl' => Admin\Admin::detailUrl($appointment->id)],
            [sprintf('Reply-To: %s <%s>', self::headerSafe($appointment->name), $appointment->email)],
        );
    }

    public static function sendClientReceipt(object $appointment): bool
    {
        return self::send(
            [$appointment->email],
            'We hebben je aanvraag ontvangen',
            'client-receipt',
            ['appointment' => $appointment],
            self::studioReplyTo(),
        );
    }

    public static function sendConfirmation(object $appointment, string $personalMessage): bool
    {
        return self::send(
            [$appointment->email],
            sprintf('Je %s is ingepland', self::shootName($appointment->shoot_type)),
            'client-confirmation',
            ['appointment' => $appointment, 'personalMessage' => $personalMessage],
            self::studioReplyTo(),
        );
    }

    public static function sendTest(string $to): bool
    {
        return self::send([$to], 'Testmail van ' . self::siteName(), 'test', []);
    }

    /** A preferred date ("2027-03-14" → "zondag 14 maart 2027") or month ("2027-03" → "maart 2027"). */
    public static function formatDate(string $date): string
    {
        if (preg_match('/^\d{4}-\d{2}$/', $date)) {
            $month = \DateTimeImmutable::createFromFormat('!Y-m-d', $date . '-01', wp_timezone());

            return $month ? wp_date('F Y', $month->getTimestamp()) : $date;
        }

        $parsed = \DateTimeImmutable::createFromFormat('!Y-m-d', $date, wp_timezone());

        return $parsed ? wp_date('l j F Y', $parsed->getTimestamp()) : $date;
    }

    public static function formatDateTime(?string $localDateTime): string
    {
        if (! $localDateTime) {
            return '';
        }

        $parsed = \DateTimeImmutable::createFromFormat('Y-m-d H:i:s', $localDateTime, wp_timezone());

        return $parsed ? wp_date('l j F Y \o\m H:i', $parsed->getTimestamp()) : $localDateTime;
    }

    public static function shootName(string $type): string
    {
        $type = mb_strtolower(trim($type));

        return str_ends_with($type, 'shoot') ? $type : trim("{$type} fotoshoot");
    }

    public static function siteName(): string
    {
        return wp_specialchars_decode(get_bloginfo('name'), ENT_QUOTES);
    }

    private static function send(array $to, string $subject, string $template, array $vars, array $headers = []): bool
    {
        $body = self::render('emails/layout', [
            'subject' => $subject,
            'content' => self::render("emails/{$template}", $vars),
            'siteName' => self::siteName(),
            'siteUrl' => home_url('/'),
        ]);

        $headers[] = 'Content-Type: text/html; charset=UTF-8';

        return wp_mail($to, $subject, $body, $headers);
    }

    private static function studioReplyTo(): array
    {
        $recipients = Settings::notifyRecipients();

        return $recipients ? ['Reply-To: ' . self::headerSafe(self::siteName()) . ' <' . $recipients[0] . '>'] : [];
    }

    private static function headerSafe(string $value): string
    {
        return trim(str_replace(["\r", "\n", '<', '>', '"', ','], ' ', $value));
    }

    private static function render(string $template, array $vars): string
    {
        extract($vars, EXTR_SKIP);
        ob_start();
        include PLUGIN_DIR . "/templates/{$template}.php";

        return (string) ob_get_clean();
    }
}
