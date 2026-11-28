<?php

namespace App\Enums;

enum ClientKind: string
{
    case Person = 'person';
    case Company = 'company';

    public function label(): string
    {
        return match ($this) {
            self::Person => 'Particular',
            self::Company => 'Empresa',
        };
    }
}
