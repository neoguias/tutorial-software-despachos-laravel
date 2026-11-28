<?php

use App\Enums\MatterStatus;
use App\Enums\ProcedureType;
use App\Livewire\Forms\MatterForm;
use App\Models\Client;
use App\Models\Matter;
use App\Models\User;
use App\Support\JudicialCalendar;
use Livewire\Attributes\Computed;
use Livewire\Attributes\Title;
use Livewire\Attributes\Url;
use Livewire\Component;

/**
 * Los expedientes del despacho con su buscador, el abogado que los lleva y el próximo plazo de
 * cada uno, más el alta de uno nuevo.
 */
new #[Title('Expedientes')] class extends Component
{
    #[Url]
    public string $search = '';

    #[Url]
    public string $lawyer = '';

    #[Url]
    public string $status = 'open';

    public MatterForm $form;

    public function mount(): void
    {
        $this->form->reference = MatterForm::nextReference();
    }

    #[Computed]
    public function calendar(): JudicialCalendar
    {
        return JudicialCalendar::fromDatabase();
    }

    #[Computed]
    public function matters()
    {
        return Matter::query()
            ->with(['client', 'lawyer', 'nextDeadline'])
            ->searchText($this->search)
            ->when($this->lawyer, fn ($query) => $query->where('user_id', $this->lawyer))
            ->when($this->status, fn ($query) => $query->where('status', $this->status))
            ->orderByDesc('reference')
            ->get();
    }

    #[Computed]
    public function lawyers()
    {
        return User::orderBy('name')->get();
    }

    #[Computed]
    public function clients()
    {
        return Client::orderBy('name')->get();
    }

    public function save(): void
    {
        $matter = $this->form->store();

        $this->form->reference = MatterForm::nextReference();
        $this->closeModal('new-matter');
        $this->notify("Expediente {$matter->reference} abierto.");
    }

    public function setStatus(int $matterId, string $status): void
    {
        $matter = Matter::findOrFail($matterId);
        $matter->update(['status' => MatterStatus::from($status)]);

        $this->notify("{$matter->reference}: ".mb_strtolower($matter->status->label()).'.', 'info');
    }
};
?>

<div>
    <div class="mb-6 flex flex-wrap items-center gap-3">
        <h1 class="mr-auto text-2xl font-semibold">Expedientes</h1>

        <input type="search" wire:model.live.debounce.300ms="search" placeholder="Buscar expediente, autos o cliente"
            class="w-72 rounded border border-slate-300 px-2 py-1.5 text-sm">

        <select wire:model.live="lawyer" class="rounded border border-slate-300 px-2 py-1.5 text-sm">
            <option value="">Todos los abogados</option>
            @foreach ($this->lawyers as $user)
                <option value="{{ $user->id }}">{{ $user->name }}</option>
            @endforeach
        </select>

        <select wire:model.live="status" class="rounded border border-slate-300 px-2 py-1.5 text-sm">
            <option value="">Abiertos y archivados</option>
            @foreach (MatterStatus::cases() as $case)
                <option value="{{ $case->value }}">{{ $case->label() }}s</option>
            @endforeach
        </select>

        <button type="button" x-on:click="Wiremodal.open('new-matter')" class="rounded bg-indigo-700 px-3 py-2 text-sm font-medium text-white hover:bg-indigo-800">
            Nuevo expediente
        </button>
    </div>

    <x-wiretable>
        <x-slot:head>
            <x-wiretable.th>Expediente</x-wiretable.th>
            <x-wiretable.th hide="lg" shrink>Procedimiento</x-wiretable.th>
            <x-wiretable.th hide="md" shrink>Abogado</x-wiretable.th>
            <x-wiretable.th shrink>Próximo plazo</x-wiretable.th>
            <x-wiretable.th actions />
        </x-slot:head>

        @forelse ($this->matters as $matter)
            <x-wiretable.row :href="route('matter', $matter)" navigate wire:key="matter-{{ $matter->id }}">
                <x-wiretable.td>
                    <x-wiretable.primary :title="$matter->title" :subtitle="$matter->reference.' · '.$matter->client->name" />
                </x-wiretable.td>
                <x-wiretable.td hide="lg" shrink>
                    {{ $matter->procedure->label() }}
                    @if ($matter->case_number)
                        <div class="text-xs text-slate-500">Autos {{ $matter->case_number }}</div>
                    @endif
                </x-wiretable.td>
                <x-wiretable.td hide="md" shrink>{{ $matter->lawyer->name }}</x-wiretable.td>
                <x-wiretable.td shrink>
                    @if ($matter->nextDeadline)
                        {{ $matter->nextDeadline->due_on->isoFormat('D MMM YYYY') }}
                        <div class="text-xs text-slate-500">{{ $matter->nextDeadline->state($this->calendar)->label() }}</div>
                    @else
                        <span class="text-slate-400">Sin plazos</span>
                    @endif
                </x-wiretable.td>
                <x-wiretable.td actions>
                    <x-wiretable.menu :label="'Acciones de '.$matter->reference">
                        <x-wiretable.menu-item :href="route('matter', $matter)">Ver expediente</x-wiretable.menu-item>
                        <x-wiretable.menu-separator />
                        @if ($matter->status === MatterStatus::Open)
                            <x-wiretable.menu-item wire:click="setStatus({{ $matter->id }}, 'closed')">Archivar</x-wiretable.menu-item>
                        @else
                            <x-wiretable.menu-item wire:click="setStatus({{ $matter->id }}, 'open')">Reabrir</x-wiretable.menu-item>
                        @endif
                    </x-wiretable.menu>
                </x-wiretable.td>
            </x-wiretable.row>
        @empty
            <x-wiretable.empty colspan="5">No hay expedientes con esa búsqueda.</x-wiretable.empty>
        @endforelse
    </x-wiretable>

    <x-wiremodal name="new-matter" title="Nuevo expediente" size="3xl" as="form" wire:submit="save">
        <x-slot:body>
            <div class="grid gap-4 sm:grid-cols-4">
                <label class="text-sm">Número
                    <input wire:model="form.reference" class="mt-1 w-full rounded border border-slate-300 px-2 py-1.5">
                    @error('form.reference') <span class="text-xs text-red-600">{{ $message }}</span> @enderror
                </label>
                <label class="text-sm sm:col-span-3">Asunto
                    <input wire:model="form.title" class="mt-1 w-full rounded border border-slate-300 px-2 py-1.5">
                    @error('form.title') <span class="text-xs text-red-600">{{ $message }}</span> @enderror
                </label>
                <label class="text-sm sm:col-span-2">Cliente
                    <select wire:model="form.client_id" class="mt-1 w-full rounded border border-slate-300 px-2 py-1.5">
                        <option value="">Elige uno</option>
                        @foreach ($this->clients as $client)
                            <option value="{{ $client->id }}">{{ $client->name }}</option>
                        @endforeach
                    </select>
                    @error('form.client_id') <span class="text-xs text-red-600">{{ $message }}</span> @enderror
                </label>
                <label class="text-sm sm:col-span-2">Abogado responsable
                    <select wire:model="form.user_id" class="mt-1 w-full rounded border border-slate-300 px-2 py-1.5">
                        <option value="">Elige uno</option>
                        @foreach ($this->lawyers as $user)
                            <option value="{{ $user->id }}">{{ $user->name }}</option>
                        @endforeach
                    </select>
                    @error('form.user_id') <span class="text-xs text-red-600">{{ $message }}</span> @enderror
                </label>
                <label class="text-sm sm:col-span-2">Procedimiento
                    <select wire:model="form.procedure" class="mt-1 w-full rounded border border-slate-300 px-2 py-1.5">
                        @foreach (ProcedureType::cases() as $case)
                            <option value="{{ $case->value }}">{{ $case->label() }}</option>
                        @endforeach
                    </select>
                </label>
                <label class="text-sm sm:col-span-2">Número de autos
                    <input wire:model="form.case_number" placeholder="Cuando lo haya" class="mt-1 w-full rounded border border-slate-300 px-2 py-1.5">
                    @error('form.case_number') <span class="text-xs text-red-600">{{ $message }}</span> @enderror
                </label>
                <label class="text-sm sm:col-span-4">Juzgado
                    <input wire:model="form.court" placeholder="Juzgado de Primera Instancia n.º 4 de Sevilla" class="mt-1 w-full rounded border border-slate-300 px-2 py-1.5">
                    @error('form.court') <span class="text-xs text-red-600">{{ $message }}</span> @enderror
                </label>
            </div>
        </x-slot:body>
        <x-slot:footer>
            <button type="button" data-wm-dismiss class="rounded border border-slate-300 px-4 py-2 text-sm hover:bg-slate-50">Cancelar</button>
            <button class="rounded bg-indigo-700 px-4 py-2 text-sm font-medium text-white hover:bg-indigo-800">Abrir expediente</button>
        </x-slot:footer>
    </x-wiremodal>
</div>
