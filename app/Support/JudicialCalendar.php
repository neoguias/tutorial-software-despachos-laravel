<?php

namespace App\Support;

use App\Models\Holiday;
use Carbon\CarbonImmutable;
use Carbon\CarbonInterface;

/**
 * El calendario de los juzgados de lo civil: qué días son hábiles y cuándo vence un plazo.
 *
 * Sigue la Ley de Enjuiciamiento Civil. Son inhábiles los sábados y domingos, los festivos,
 * los días del 24 de diciembre al 6 de enero y todo agosto (art. 130.2). En las actuaciones
 * urgentes agosto y la Navidad cuentan, y solo se saltan los fines de semana y los festivos
 * (arts. 131.3 y 133.2).
 */
final class JudicialCalendar
{
    /**
     * @param  array<string, string>  $holidays  Los festivos, con la fecha en Y-m-d y su nombre.
     */
    public function __construct(private readonly array $holidays = []) {}

    /**
     * El calendario con los festivos guardados en la base de datos.
     */
    public static function fromDatabase(): self
    {
        return new self(
            Holiday::all()->mapWithKeys(fn (Holiday $holiday) => [$holiday->date->toDateString() => $holiday->name])->all()
        );
    }

    /**
     * Por qué un día no es hábil, o null si lo es.
     */
    public function closedReason(CarbonInterface $day, bool $urgent = false): ?string
    {
        if ($day->isSaturday()) {
            return 'Sábado';
        }

        if ($day->isSunday()) {
            return 'Domingo';
        }

        // Fuera de las actuaciones urgentes, agosto y la Navidad ya son inhábiles enteros, así que
        // un festivo que caiga dentro no añade nada.
        if (! $urgent && $day->month === 8) {
            return 'Agosto';
        }

        if (! $urgent && (($day->month === 12 && $day->day >= 24) || ($day->month === 1 && $day->day <= 6))) {
            return 'Del 24 de diciembre al 6 de enero';
        }

        return $this->holidays[$day->toDateString()] ?? null;
    }

    public function isBusinessDay(CarbonInterface $day, bool $urgent = false): bool
    {
        return $this->closedReason($day, $urgent) === null;
    }

    /**
     * El último día de un plazo señalado en días.
     *
     * Se empieza a contar el día siguiente a la notificación y los días inhábiles no cuentan
     * (art. 133.1 y 133.2), así que el vencimiento siempre cae en un día hábil.
     */
    public function dueDate(CarbonInterface $notifiedOn, int $days, bool $urgent = false): CarbonImmutable
    {
        $day = CarbonImmutable::instance($notifiedOn)->startOfDay();
        $counted = 0;

        while ($counted < $days) {
            $day = $day->addDay();

            if ($this->isBusinessDay($day, $urgent)) {
                $counted++;
            }
        }

        return $day;
    }

    /**
     * El primer día hábil después de uno dado.
     */
    public function nextBusinessDay(CarbonInterface $day, bool $urgent = false): CarbonImmutable
    {
        $next = CarbonImmutable::instance($day)->startOfDay()->addDay();

        while (! $this->isBusinessDay($next, $urgent)) {
            $next = $next->addDay();
        }

        return $next;
    }

    /**
     * Hasta cuándo se puede presentar el escrito: las 15:00 del día hábil siguiente al
     * vencimiento (art. 135.5).
     */
    public function filingDeadline(CarbonInterface $dueOn, bool $urgent = false): CarbonImmutable
    {
        return $this->nextBusinessDay($dueOn, $urgent)->setTime(15, 0);
    }

    /**
     * Cuántos días hábiles quedan desde mañana hasta el vencimiento, ambos incluidos. Si vence
     * hoy o ya ha vencido, son cero.
     */
    public function businessDaysUntil(CarbonInterface $today, CarbonInterface $dueOn, bool $urgent = false): int
    {
        $day = CarbonImmutable::instance($today)->startOfDay();
        $count = 0;

        while ($day->lt($dueOn)) {
            $day = $day->addDay();

            if ($this->isBusinessDay($day, $urgent)) {
                $count++;
            }
        }

        return $count;
    }

    /**
     * Los días de un periodo que no son hábiles, con el motivo, para pintarlos en el calendario
     * del formulario.
     *
     * @return array<string, string>
     */
    public function closedDaysBetween(CarbonInterface $from, CarbonInterface $to, bool $urgent = false): array
    {
        $closed = [];

        for ($day = CarbonImmutable::instance($from)->startOfDay(); $day->lte($to); $day = $day->addDay()) {
            if ($reason = $this->closedReason($day, $urgent)) {
                $closed[$day->toDateString()] = $reason;
            }
        }

        return $closed;
    }
}
