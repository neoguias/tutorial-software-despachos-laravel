<?php

namespace App\Livewire\Forms;

use App\Models\Deadline;
use App\Models\Matter;
use App\Support\JudicialCalendar;
use Illuminate\Support\Carbon;
use Livewire\Form;

class DeadlineForm extends Form
{
    public string $preset = '';

    public string $action = '';

    public string $notified_on = '';

    public ?int $days = null;

    public bool $urgent = false;

    protected function rules(): array
    {
        return [
            'action' => ['required', 'string', 'max:160'],
            'notified_on' => ['required', 'date', 'before_or_equal:today'],
            'days' => ['required', 'integer', 'min:1', 'max:365'],
            'urgent' => ['boolean'],
        ];
    }

    /**
     * Rellena el trámite y los días con uno de los plazos habituales de la configuración.
     */
    public function applyPreset(): void
    {
        $preset = config('firm.presets')[$this->preset] ?? null;

        if ($preset) {
            $this->action = $preset['action'];
            $this->days = $preset['days'];
        }
    }

    public function store(Matter $matter, JudicialCalendar $calendar): Deadline
    {
        $data = $this->validate();

        $deadline = $matter->deadlines()->create([
            ...$data,
            'due_on' => $calendar->dueDate(Carbon::parse($data['notified_on']), $data['days'], $data['urgent']),
        ]);

        $this->reset();

        return $deadline;
    }
}
