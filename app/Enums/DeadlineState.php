<?php

namespace App\Enums;

enum DeadlineState: string
{
    case Done = 'done';
    case Missed = 'missed';
    case GraceDay = 'grace_day';
    case DueToday = 'due_today';
    case Soon = 'soon';
    case Pending = 'pending';

    public function label(): string
    {
        return match ($this) {
            self::Done => 'Presentado',
            self::Missed => 'Vencido',
            self::GraceDay => 'Día de gracia',
            self::DueToday => 'Vence hoy',
            self::Soon => 'Vence pronto',
            self::Pending => 'En plazo',
        };
    }
}
