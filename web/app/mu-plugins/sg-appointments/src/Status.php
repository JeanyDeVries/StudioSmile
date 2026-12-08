<?php

namespace StudioGlimlach\Appointments;

final class Status
{
    public const NEW = 'new';
    public const CONTACTED = 'contacted';
    public const BOOKED = 'booked';
    public const DONE = 'done';
    public const CANCELLED = 'cancelled';

    public static function labels(): array
    {
        return [
            self::NEW => 'Nieuw',
            self::CONTACTED => 'In contact',
            self::BOOKED => 'Ingepland',
            self::DONE => 'Afgerond',
            self::CANCELLED => 'Geannuleerd',
        ];
    }

    public static function label(string $status): string
    {
        return self::labels()[$status] ?? $status;
    }

    public static function isValid(string $status): bool
    {
        return array_key_exists($status, self::labels());
    }
}
