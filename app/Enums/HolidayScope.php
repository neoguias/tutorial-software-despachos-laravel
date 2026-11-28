<?php

namespace App\Enums;

enum HolidayScope: string
{
    case National = 'national';
    case Regional = 'regional';
    case Local = 'local';

    public function label(): string
    {
        return match ($this) {
            self::National => 'Nacional',
            self::Regional => config('firm.region'),
            self::Local => config('firm.locality'),
        };
    }
}
