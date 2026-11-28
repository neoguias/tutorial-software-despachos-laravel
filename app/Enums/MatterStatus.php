<?php

namespace App\Enums;

enum MatterStatus: string
{
    case Open = 'open';
    case Closed = 'closed';

    public function label(): string
    {
        return match ($this) {
            self::Open => 'Abierto',
            self::Closed => 'Archivado',
        };
    }
}
