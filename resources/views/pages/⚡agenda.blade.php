<?php

use App\Enums\DeadlineState;
use App\Models\Deadline;
use App\Models\User;
use App\Support\JudicialCalendar;
use Livewire\Attributes\Computed;
use Livewire\Attributes\Title;
use Livewire\Attributes\Url;
use Livewire\Component;

/**
 * La agenda del despacho: los plazos sin presentar que vencen en los próximos días, agrupados
 * por día de vencimiento y coloreados según lo que queda.
 */
new #[Title('Agenda')] class extends Component
{
    #[Url]
    public string $lawyer = '';

    #[Computed]
    public function calendar(): JudicialCalendar
    {
        return JudicialCalendar::fromDatabase();
    }

    #[Computed]
    public function lawyers()
    {
        return User::orderBy('name')->get();
    }

    #[Computed]
    public function deadlines()
    {
        return Deadline::pending()
            ->with(['matter.client', 'matter.lawyer'])
            ->when($this->lawyer, fn ($query) => $query->whereRelation('matter', 'user_id', $this->lawyer))
            ->where('due_on', '<=', today()->addDays(config('firm.agenda_days')))
            ->orderBy('due_on')
            ->get();
    }

    public function complete(int $deadlineId): void
    {
        $deadline = Deadline::with('matter')->findOrFail($deadlineId);
        $deadline->update(['completed_at' => now()]);

        $this->notify("{$deadline->action} de {$deadline->matter->reference}, presentado.");
    }
};
?>

<div>
    <div class="mb-6 flex flex-wrap items-center gap-3">
        <div class="mr-auto">
            <h1 class="text-2xl font-semibold">Agenda</h1>
            <p class="text-sm text-slate-500">Plazos sin presentar hasta el {{ today()->addDays(config('firm.agenda_days'))->isoFormat('D [de] MMMM') }}.</p>
        </div>

        <select wire:model.live="lawyer" class="rounded border border-slate-300 px-2 py-1.5 text-sm">
            <option value="">Todo el despacho</option>
            @foreach ($this->lawyers as $user)
                <option value="{{ $user->id }}">{{ $user->name }}</option>
            @endforeach
        </select>
    </div>

    @forelse ($this->deadlines->groupBy(fn ($deadline) => $deadline->due_on->toDateString()) as $day => $deadlines)
        <section wire:key="day-{{ $day }}" class="mb-6">
            <h2 class="mb-2 text-sm font-semibold uppercase tracking-wide text-slate-500">
                Vencen el {{ \Illuminate\Support\Carbon::parse($day)->isoFormat('dddd D [de] MMMM') }}
            </h2>
            <ul class="divide-y divide-slate-100 rounded-lg border border-slate-200 bg-white">
                @foreach ($deadlines as $deadline)
                    @php($state = $deadline->state($this->calendar))
                    <li wire:key="deadline-{{ $deadline->id }}" class="flex flex-wrap items-center gap-3 px-4 py-3 text-sm">
                        <span @class([
                            'w-36 shrink-0 rounded-full px-2 py-0.5 text-center text-xs font-medium',
                            'bg-red-100 text-red-800' => in_array($state, [DeadlineState::DueToday, DeadlineState::GraceDay, DeadlineState::Missed]),
                            'bg-amber-100 text-amber-800' => $state === DeadlineState::Soon,
                            'bg-slate-100 text-slate-600' => $state === DeadlineState::Pending,
                        ])>{{ $state->label() }}</span>
                        <div class="mr-auto min-w-0">
                            <div class="font-medium">{{ $deadline->action }}@if ($deadline->urgent) <span class="text-xs font-normal text-red-700">· urgente</span>@endif</div>
                            <div class="text-xs text-slate-500">
                                <a href="{{ route('matter', $deadline->matter) }}" wire:navigate class="text-indigo-700 hover:underline">{{ $deadline->matter->reference }}</a>
                                · {{ $deadline->matter->client->name }} · {{ $deadline->matter->lawyer->name }}
                            </div>
                            @if ($state === DeadlineState::GraceDay)
                                <div class="text-xs text-red-700">Aún se puede presentar hasta el {{ $deadline->filingDeadline($this->calendar)->isoFormat('dddd D [a las] HH:mm') }} (art. 135.5 LEC).</div>
                            @endif
                        </div>
                        <button wire:click="complete({{ $deadline->id }})" class="rounded border border-slate-300 px-2 py-1 text-xs hover:bg-slate-50">Presentado</button>
                    </li>
                @endforeach
            </ul>
        </section>
    @empty
        <p class="text-slate-500">No hay plazos pendientes en los próximos días.</p>
    @endforelse
</div>
