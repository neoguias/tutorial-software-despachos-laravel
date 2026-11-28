<?php

use App\Enums\DeadlineState;
use App\Livewire\Forms\DeadlineForm;
use App\Models\Deadline;
use App\Models\Matter;
use App\Support\JudicialCalendar;
use Illuminate\Support\Carbon;
use Livewire\Attributes\Computed;
use Livewire\Component;

/**
 * La ficha de un expediente: sus datos, sus plazos y el alta de uno nuevo con el vencimiento
 * calculado antes de guardarlo.
 */
new class extends Component
{
    public Matter $matter;

    public DeadlineForm $form;

    public function mount(Matter $matter): void
    {
        $this->matter = $matter->load(['client', 'lawyer']);
    }

    public function render()
    {
        return $this->view()->title("{$this->matter->reference} · {$this->matter->title}");
    }

    #[Computed]
    public function calendar(): JudicialCalendar
    {
        return JudicialCalendar::fromDatabase();
    }

    #[Computed]
    public function deadlines()
    {
        return $this->matter->deadlines()->get();
    }

    /**
     * Los días inhábiles de los últimos meses, para que el calendario de la notificación los
     * pinte. Se pueden elegir igual, porque una notificación puede llegar en sábado.
     */
    #[Computed]
    public function closedDays(): array
    {
        return $this->calendar->closedDaysBetween(today()->subMonths(3), today(), $this->form->urgent);
    }

    /**
     * El vencimiento que saldría con lo que hay escrito en el formulario, y los días inhábiles
     * que se ha saltado por el camino, sin contar los fines de semana.
     */
    #[Computed]
    public function preview(): ?array
    {
        if (! $this->form->notified_on || ! $this->form->days || $this->form->days < 1) {
            return null;
        }

        $notifiedOn = Carbon::parse($this->form->notified_on);
        $dueOn = $this->calendar->dueDate($notifiedOn, (int) $this->form->days, $this->form->urgent);

        $skipped = collect($this->calendar->closedDaysBetween($notifiedOn->copy()->addDay(), $dueOn, $this->form->urgent))
            ->reject(fn (string $reason) => in_array($reason, ['Sábado', 'Domingo'], true))
            ->unique()
            ->values();

        return [
            'due' => $dueOn,
            'filing' => $this->calendar->filingDeadline($dueOn, $this->form->urgent),
            'skipped' => $skipped,
        ];
    }

    public function updated(string $property): void
    {
        if ($property === 'form.preset') {
            $this->form->applyPreset();
        }
    }

    public function save(): void
    {
        $deadline = $this->form->store($this->matter, $this->calendar);

        $this->notify("Plazo guardado. Vence el {$deadline->due_on->isoFormat('dddd D [de] MMMM')}.");
    }

    public function complete(int $deadlineId): void
    {
        $deadline = $this->matter->deadlines()->findOrFail($deadlineId);
        $deadline->update(['completed_at' => now()]);

        $this->notify("{$deadline->action}, presentado.");
    }
};
?>

<div>
    <a href="{{ route('matters') }}" wire:navigate class="text-sm text-indigo-700 hover:underline">← Expedientes</a>

    <div class="mt-3 mb-6">
        <p class="text-sm text-slate-500">{{ $matter->reference }} · {{ $matter->procedure->label() }} · {{ $matter->status->label() }}</p>
        <h1 class="text-2xl font-semibold">{{ $matter->title }}</h1>
    </div>

    <div class="grid gap-6 lg:grid-cols-3">
        <div class="lg:col-span-2">
            <dl class="grid gap-4 rounded-lg border border-slate-200 bg-white p-4 text-sm sm:grid-cols-2">
                <div>
                    <dt class="text-slate-500">Cliente</dt>
                    <dd class="font-medium">{{ $matter->client->name }}</dd>
                    <dd class="text-xs text-slate-500">{{ $matter->client->kind->label() }}@if ($matter->client->tax_id) · {{ $matter->client->tax_id }}@endif</dd>
                </div>
                <div>
                    <dt class="text-slate-500">Abogado responsable</dt>
                    <dd class="font-medium">{{ $matter->lawyer->name }}</dd>
                    <dd class="text-xs text-slate-500">{{ $matter->lawyer->email }}</dd>
                </div>
                <div>
                    <dt class="text-slate-500">Juzgado</dt>
                    <dd>{{ $matter->court ?: 'Sin juzgado todavía' }}</dd>
                </div>
                <div>
                    <dt class="text-slate-500">Autos</dt>
                    <dd>{{ $matter->case_number ?: 'Sin número todavía' }}</dd>
                </div>
            </dl>

            <h2 class="mt-8 mb-3 text-lg font-semibold">Plazos</h2>
            <ul class="divide-y divide-slate-100 rounded-lg border border-slate-200 bg-white">
                @forelse ($this->deadlines as $deadline)
                    @php($state = $deadline->state($this->calendar))
                    <li wire:key="deadline-{{ $deadline->id }}" class="flex flex-wrap items-center gap-3 px-4 py-3 text-sm">
                        <div class="mr-auto min-w-0">
                            <div class="font-medium">{{ $deadline->action }}</div>
                            <div class="text-xs text-slate-500">
                                Notificado el {{ $deadline->notified_on->isoFormat('D [de] MMMM') }} · {{ $deadline->days }} días hábiles{{ $deadline->urgent ? ', urgente' : '' }}
                            </div>
                        </div>
                        <div class="text-right">
                            <div>Vence el {{ $deadline->due_on->isoFormat('ddd D [de] MMMM') }}</div>
                            <div class="text-xs text-slate-500">Hasta el {{ $deadline->filingDeadline($this->calendar)->isoFormat('ddd D [a las] HH:mm') }}</div>
                        </div>
                        <span @class([
                            'w-28 rounded-full px-2 py-0.5 text-center text-xs font-medium',
                            'bg-red-100 text-red-800' => in_array($state, [DeadlineState::DueToday, DeadlineState::GraceDay, DeadlineState::Missed]),
                            'bg-amber-100 text-amber-800' => $state === DeadlineState::Soon,
                            'bg-slate-100 text-slate-600' => $state === DeadlineState::Pending,
                            'bg-emerald-50 text-emerald-700' => $state === DeadlineState::Done,
                        ])>{{ $state->label() }}</span>
                        @if (! $deadline->completed_at)
                            <button wire:click="complete({{ $deadline->id }})" class="rounded border border-slate-300 px-2 py-1 text-xs hover:bg-slate-50">Presentado</button>
                        @endif
                    </li>
                @empty
                    <li class="px-4 py-3 text-sm text-slate-500">Este expediente todavía no tiene plazos.</li>
                @endforelse
            </ul>
        </div>

        <form wire:submit="save" class="h-fit rounded-lg border border-slate-200 bg-white p-4">
            <h2 class="mb-3 text-lg font-semibold">Nuevo plazo</h2>

            <label class="block text-sm">Plazo habitual
                <select wire:model.live="form.preset" class="mt-1 w-full rounded border border-slate-300 px-2 py-1.5">
                    <option value="">Otro</option>
                    @foreach (config('firm.presets') as $index => $preset)
                        <option value="{{ $index }}">{{ $preset['action'] }} ({{ $preset['days'] }} días, art. {{ $preset['article'] }})</option>
                    @endforeach
                </select>
            </label>

            <label class="mt-3 block text-sm">Trámite
                <input wire:model="form.action" class="mt-1 w-full rounded border border-slate-300 px-2 py-1.5">
                @error('form.action') <span class="text-xs text-red-600">{{ $message }}</span> @enderror
            </label>

            <div class="mt-3 grid grid-cols-2 gap-3">
                <label class="block text-sm">Notificado el
                    <x-wirepicker id="notified-on" wire:model.live="form.notified_on" :max="today()->toDateString()"
                        :disabled-dates="$this->closedDays" allow-unavailable
                        trigger-class="mt-1 rounded border border-slate-300 px-2 py-1.5 text-sm" />
                    @error('form.notified_on') <span class="text-xs text-red-600">{{ $message }}</span> @enderror
                </label>
                <label class="block text-sm">Días hábiles
                    <input type="number" min="1" wire:model.live.debounce.300ms="form.days" class="mt-1 w-full rounded border border-slate-300 px-2 py-1.5">
                    @error('form.days') <span class="text-xs text-red-600">{{ $message }}</span> @enderror
                </label>
            </div>

            <label class="mt-3 flex items-center gap-2 text-sm">
                <input type="checkbox" wire:model.live="form.urgent" class="rounded border-slate-300">
                Actuación urgente (agosto y Navidad cuentan)
            </label>

            @if ($this->preview)
                <div class="mt-4 rounded bg-indigo-50 p-3 text-sm text-indigo-900">
                    <p>Vence el <strong>{{ $this->preview['due']->isoFormat('dddd D [de] MMMM [de] YYYY') }}</strong>.</p>
                    <p class="text-xs">Se puede presentar hasta el {{ $this->preview['filing']->isoFormat('dddd D [de] MMMM [a las] HH:mm') }}.</p>
                    @if ($this->preview['skipped']->isNotEmpty())
                        <p class="mt-2 text-xs">Además de los fines de semana, no cuentan:</p>
                        <ul class="mt-1 flex flex-wrap gap-1">
                            @foreach ($this->preview['skipped'] as $reason)
                                <li class="rounded bg-white px-1.5 py-0.5 text-xs">{{ $reason }}</li>
                            @endforeach
                        </ul>
                    @endif
                </div>
            @endif

            <button class="mt-4 w-full rounded bg-indigo-700 px-4 py-2 text-sm font-medium text-white hover:bg-indigo-800">Guardar plazo</button>
        </form>
    </div>
</div>
