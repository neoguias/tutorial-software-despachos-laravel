<?php

namespace App\Enums;

enum ProcedureType: string
{
    case Ordinary = 'ordinary';
    case Verbal = 'verbal';
    case PaymentOrder = 'payment_order';
    case Enforcement = 'enforcement';

    public function label(): string
    {
        return match ($this) {
            self::Ordinary => 'Juicio ordinario',
            self::Verbal => 'Juicio verbal',
            self::PaymentOrder => 'Monitorio',
            self::Enforcement => 'Ejecución',
        };
    }
}
