<?php

use App\Enums\HolidayScope;
use App\Models\Deadline;
use App\Models\Holiday;
use Illuminate\Validation\Rule;
use Livewire\Attributes\Computed;
use Livewire\Attributes\Title;
use Livewire\Attributes\Url;
use Livewire\Component;

/**
 * Los festivos que cuentan para los plazos. Los nacionales y autonómicos vienen del BOE y los
 * locales se añaden cada año cuando los publica el boletín de la comunidad. Cada cambio vuelve a
 * calcular los plazos abiertos.
 */
new #[Title('Festivos')] class extends Component
{
    #[Url]
    public int $year;

    public string $date = '';

    public string $name = '';

    public string $scope = 'local';

    public function mount(): void
    {
        $this->year ??= now()->year;
    }

    #[Computed]
    public function years()
    {
        return Holiday::pluck('date')->map->year->push($this->year)->unique()->sort()->values();
    }

    #[Computed]
    public function holidays()
    {
        return Holiday::whereYear('date', $this->year)->orderBy('date')->get();
    }

    public function save(): void
    {
        $data = $this->validate([
            'date' => ['required', 'date', Rule::unique('holidays', 'date')],
            'name' => ['required', 'string', 'max:120'],
            'scope' => ['required', Rule::enum(HolidayScope::class)],
        ]);

        Holiday::create($data);
        $this->reset('date', 'name');

        $this->afterChange('Festivo añadido.');
    }

    public function delete(int $holidayId): void
    {
        Holiday::findOrFail($holidayId)->delete();

        $this->afterChange('Festivo quitado.');
    }

    /**
     * Un festivo nuevo o quitado mueve los plazos que pasan por ese día.
     */
    private function afterChange(string $message): void
    {
        $moved = Deadline::recalculatePending();

        $this->notify(match ($moved) {
            0 => "{$message} Ningún plazo cambia de fecha.",
            1 => "{$message} Un plazo cambia de fecha.",
            default => "{$message} {$moved} plazos cambian de fecha.",
        });
    }
};
?>

<div>
    <div class="mb-6 flex flex-wrap items-center gap-3">
        <div class="mr-auto">
            <h1 class="text-2xl font-semibold">Festivos</h1>
            <p class="text-sm text-slate-500">Los de {{ config('firm.locality') }}: nacionales, de {{ config('firm.region') }} y locales.</p>
        </div>

        <select wire:model.live="year" class="rounded border border-slate-300 px-2 py-1.5 text-sm">
            @foreach ($this->years as $option)
                <option value="{{ $option }}">{{ $option }}</option>
            @endforeach
        </select>
    </div>

    <div class="grid gap-6 lg:grid-cols-3">
        <ul class="divide-y divide-slate-100 rounded-lg border border-slate-200 bg-white lg:col-span-2">
            @forelse ($this->holidays as $holiday)
                <li wire:key="holiday-{{ $holiday->id }}" class="flex items-center gap-3 px-4 py-2.5 text-sm">
                    <span class="w-40 shrink-0 font-mono text-xs">{{ $holiday->date->isoFormat('ddd D MMM') }}</span>
                    <span class="mr-auto">{{ $holiday->name }}</span>
                    <span @class([
                        'rounded-full px-2 py-0.5 text-xs',
                        'bg-slate-100 text-slate-600' => $holiday->scope === HolidayScope::National,
                        'bg-emerald-50 text-emerald-700' => $holiday->scope === HolidayScope::Regional,
                        'bg-indigo-50 text-indigo-700' => $holiday->scope === HolidayScope::Local,
                    ])>{{ $holiday->scope->label() }}</span>
                    <button wire:click="delete({{ $holiday->id }})" class="text-xs text-slate-400 hover:text-red-700" aria-label="Quitar {{ $holiday->name }}">Quitar</button>
                </li>
            @empty
                <li class="px-4 py-3 text-sm text-slate-500">No hay festivos guardados para {{ $year }}.</li>
            @endforelse
        </ul>

        <form wire:submit="save" class="h-fit rounded-lg border border-slate-200 bg-white p-4">
            <h2 class="mb-3 text-lg font-semibold">Añadir festivo</h2>
            <label class="block text-sm">Día
                <x-wirepicker id="holiday-date" wire:model="date" trigger-class="mt-1 rounded border border-slate-300 px-2 py-1.5 text-sm" />
                @error('date') <span class="text-xs text-red-600">{{ $message }}</span> @enderror
            </label>
            <label class="mt-3 block text-sm">Nombre
                <input wire:model="name" placeholder="Miércoles de Feria" class="mt-1 w-full rounded border border-slate-300 px-2 py-1.5">
                @error('name') <span class="text-xs text-red-600">{{ $message }}</span> @enderror
            </label>
            <label class="mt-3 block text-sm">Ámbito
                <select wire:model="scope" class="mt-1 w-full rounded border border-slate-300 px-2 py-1.5">
                    @foreach (HolidayScope::cases() as $case)
                        <option value="{{ $case->value }}">{{ $case->label() }}</option>
                    @endforeach
                </select>
            </label>
            <button class="mt-4 w-full rounded bg-indigo-700 px-4 py-2 text-sm font-medium text-white hover:bg-indigo-800">Añadir festivo</button>
        </form>
    </div>
</div>
