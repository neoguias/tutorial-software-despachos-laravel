<?php

namespace Tests\Feature;

use App\Enums\DeadlineState;
use App\Models\Deadline;
use App\Support\JudicialCalendar;
use Carbon\CarbonImmutable;
use Tests\TestCase;

/**
 * El cómputo de plazos con fechas reales de 2026. Los festivos son los de Sevilla.
 */
class JudicialCalendarTest extends TestCase
{
    private function calendar(): JudicialCalendar
    {
        return new JudicialCalendar([
            '2026-08-15' => 'Asunción de la Virgen',
            '2026-12-07' => 'Lunes siguiente al Día de la Constitución Española',
            '2026-12-08' => 'Inmaculada Concepción',
            '2026-12-25' => 'Natividad del Señor',
            '2027-01-01' => 'Año Nuevo',
            '2027-01-06' => 'Epifanía del Señor',
        ]);
    }

    private function date(string $date): CarbonImmutable
    {
        return CarbonImmutable::parse($date);
    }

    public function test_it_starts_counting_the_day_after_the_notification_and_skips_the_weekend(): void
    {
        // Notificado el viernes 27 de noviembre: cuenta de lunes a viernes.
        $this->assertSame('2026-12-04', $this->calendar()->dueDate($this->date('2026-11-27'), 5)->toDateString());
    }

    public function test_it_skips_holidays(): void
    {
        // El 7 y el 8 de diciembre son festivos, así que el plazo se alarga dos días.
        $this->assertSame('2026-12-14', $this->calendar()->dueDate($this->date('2026-12-03'), 5)->toDateString());
        $this->assertSame('2026-12-10', (new JudicialCalendar)->dueDate($this->date('2026-12-03'), 5)->toDateString());
    }

    public function test_it_skips_from_christmas_eve_to_epiphany(): void
    {
        $this->assertSame('2027-01-08', $this->calendar()->dueDate($this->date('2026-12-18'), 5)->toDateString());
    }

    public function test_it_skips_august(): void
    {
        $this->assertSame('2026-09-03', $this->calendar()->dueDate($this->date('2026-07-29'), 5)->toDateString());
    }

    public function test_urgent_deadlines_run_in_august_and_at_christmas_but_not_on_holidays(): void
    {
        $this->assertSame('2026-08-05', $this->calendar()->dueDate($this->date('2026-07-29'), 5, urgent: true)->toDateString());
        $this->assertSame('2026-12-29', $this->calendar()->dueDate($this->date('2026-12-23'), 3, urgent: true)->toDateString());
    }

    public function test_a_notification_on_a_saturday_starts_counting_on_monday(): void
    {
        $this->assertSame('2026-11-30', $this->calendar()->dueDate($this->date('2026-11-28'), 1)->toDateString());
    }

    public function test_the_filing_deadline_is_three_pm_on_the_next_business_day(): void
    {
        $this->assertSame('2026-12-09 15:00', $this->calendar()->filingDeadline($this->date('2026-12-04'))->format('Y-m-d H:i'));
        $this->assertSame('2026-09-01 15:00', $this->calendar()->filingDeadline($this->date('2026-07-31'))->format('Y-m-d H:i'));
    }

    public function test_it_tells_why_a_day_is_not_a_business_day(): void
    {
        $calendar = $this->calendar();

        $this->assertSame('Inmaculada Concepción', $calendar->closedReason($this->date('2026-12-08')));
        $this->assertSame('Agosto', $calendar->closedReason($this->date('2026-08-12')));
        $this->assertSame('Del 24 de diciembre al 6 de enero', $calendar->closedReason($this->date('2026-12-30')));
        $this->assertSame('Del 24 de diciembre al 6 de enero', $calendar->closedReason($this->date('2026-12-25')));
        $this->assertSame('Natividad del Señor', $calendar->closedReason($this->date('2026-12-25'), urgent: true));
        $this->assertNull($calendar->closedReason($this->date('2026-12-30'), urgent: true));
        $this->assertNull($calendar->closedReason($this->date('2026-12-09')));
    }

    public function test_a_deadline_knows_how_it_stands(): void
    {
        $calendar = $this->calendar();
        $deadline = new Deadline(['notified_on' => '2026-11-27', 'days' => 5, 'urgent' => false, 'due_on' => '2026-12-04']);

        $this->assertSame(DeadlineState::Pending, $deadline->state($calendar, $this->date('2026-11-27 10:00')));
        $this->assertSame(DeadlineState::Soon, $deadline->state($calendar, $this->date('2026-12-01 10:00')));
        $this->assertSame(DeadlineState::DueToday, $deadline->state($calendar, $this->date('2026-12-04 18:00')));
        // Vence el viernes 4, el lunes 7 y el martes 8 son festivos: se puede presentar hasta el miércoles a las 15:00.
        $this->assertSame(DeadlineState::GraceDay, $deadline->state($calendar, $this->date('2026-12-05 11:00')));
        $this->assertSame(DeadlineState::GraceDay, $deadline->state($calendar, $this->date('2026-12-09 14:59')));
        $this->assertSame(DeadlineState::Missed, $deadline->state($calendar, $this->date('2026-12-09 15:00')));

        $deadline->completed_at = $this->date('2026-12-02 12:00');
        $this->assertSame(DeadlineState::Done, $deadline->state($calendar, $this->date('2026-12-09 16:00')));
    }
}
