<?php

namespace App\Models;

use App\Enums\DeadlineState;
use App\Support\JudicialCalendar;
use Carbon\CarbonImmutable;
use Carbon\CarbonInterface;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Un plazo procesal: lo que hay que presentar, cuándo se notificó y cuántos días hábiles hay.
 * El vencimiento se calcula al guardarlo y se vuelve a calcular si cambian los festivos.
 */
class Deadline extends Model
{
    protected $fillable = ['action', 'notified_on', 'days', 'urgent', 'due_on', 'completed_at'];

    protected function casts(): array
    {
        return [
            'notified_on' => 'date',
            'due_on' => 'date',
            'urgent' => 'boolean',
            'completed_at' => 'datetime',
        ];
    }

    public function matter(): BelongsTo
    {
        return $this->belongsTo(Matter::class);
    }

    public function scopePending(Builder $query): void
    {
        $query->whereNull('completed_at');
    }

    /**
     * Calcula el vencimiento con los festivos de ahora y dice si ha cambiado. Al dar de alta un
     * festivo local, los plazos abiertos que pasan por ese día se alargan uno.
     */
    public function recalculate(JudicialCalendar $calendar): bool
    {
        $this->due_on = $calendar->dueDate($this->notified_on, $this->days, $this->urgent);

        if (! $this->isDirty('due_on')) {
            return false;
        }

        $this->save();

        return true;
    }

    /**
     * Vuelve a calcular los plazos que siguen abiertos y devuelve cuántos cambian de fecha.
     */
    public static function recalculatePending(): int
    {
        $calendar = JudicialCalendar::fromDatabase();

        return static::pending()->get()->filter->recalculate($calendar)->count();
    }

    public function filingDeadline(JudicialCalendar $calendar): CarbonImmutable
    {
        return $calendar->filingDeadline($this->due_on, $this->urgent);
    }

    /**
     * Cómo está el plazo en este momento, para colorearlo en la agenda.
     */
    public function state(JudicialCalendar $calendar, ?CarbonInterface $now = null): DeadlineState
    {
        $now = CarbonImmutable::instance($now ?? now());

        if ($this->completed_at) {
            return DeadlineState::Done;
        }

        if ($now->isSameDay($this->due_on)) {
            return DeadlineState::DueToday;
        }

        if ($now->gt($this->due_on)) {
            return $now->lt($this->filingDeadline($calendar)) ? DeadlineState::GraceDay : DeadlineState::Missed;
        }

        return $calendar->businessDaysUntil($now, $this->due_on, $this->urgent) <= config('firm.reminder_business_days')
            ? DeadlineState::Soon
            : DeadlineState::Pending;
    }
}
