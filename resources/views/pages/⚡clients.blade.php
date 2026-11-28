<?php

use App\Enums\ClientKind;
use App\Livewire\Forms\ClientForm;
use App\Models\Client;
use Livewire\Attributes\Computed;
use Livewire\Attributes\Title;
use Livewire\Attributes\Url;
use Livewire\Component;

/**
 * Los clientes del despacho, particulares y empresas, con cuántos expedientes tiene abiertos
 * cada uno.
 */
new #[Title('Clientes')] class extends Component
{
    #[Url]
    public string $search = '';

    public ClientForm $form;

    #[Computed]
    public function clients()
    {
        return Client::query()
            ->withCount(['matters' => fn ($query) => $query->where('status', 'open')])
            ->searchText($this->search)
            ->orderBy('name')
            ->get();
    }

    public function save(): void
    {
        $client = $this->form->store();

        $this->closeModal('new-client');
        $this->notify("{$client->name}, dado de alta.");
    }
};
?>

<div>
    <div class="mb-6 flex flex-wrap items-center gap-3">
        <h1 class="mr-auto text-2xl font-semibold">Clientes</h1>

        <input type="search" wire:model.live.debounce.300ms="search" placeholder="Buscar por nombre, NIF o email"
            class="w-64 rounded border border-slate-300 px-2 py-1.5 text-sm">

        <button type="button" x-on:click="Wiremodal.open('new-client')" class="rounded bg-indigo-700 px-3 py-2 text-sm font-medium text-white hover:bg-indigo-800">
            Nuevo cliente
        </button>
    </div>

    <x-wiretable>
        <x-slot:head>
            <x-wiretable.th>Cliente</x-wiretable.th>
            <x-wiretable.th hide="md" shrink>NIF</x-wiretable.th>
            <x-wiretable.th hide="lg" shrink>Contacto</x-wiretable.th>
            <x-wiretable.th shrink align="right">Expedientes abiertos</x-wiretable.th>
        </x-slot:head>

        @forelse ($this->clients as $client)
            <x-wiretable.row wire:key="client-{{ $client->id }}">
                <x-wiretable.td>
                    <x-wiretable.primary :title="$client->name" :subtitle="$client->kind->label()" />
                </x-wiretable.td>
                <x-wiretable.td hide="md" shrink>{{ $client->tax_id }}</x-wiretable.td>
                <x-wiretable.td hide="lg" shrink>
                    {{ $client->email }}
                    <div class="text-xs text-slate-500">{{ $client->phone }}</div>
                </x-wiretable.td>
                <x-wiretable.td shrink align="right">
                    <a href="{{ route('matters', ['search' => $client->name]) }}" wire:navigate class="text-indigo-700 hover:underline">{{ $client->matters_count }}</a>
                </x-wiretable.td>
            </x-wiretable.row>
        @empty
            <x-wiretable.empty colspan="4">No hay clientes con esa búsqueda.</x-wiretable.empty>
        @endforelse
    </x-wiretable>

    <x-wiremodal name="new-client" title="Nuevo cliente" size="2xl" as="form" wire:submit="save">
        <x-slot:body>
            <div class="grid gap-4 sm:grid-cols-2">
                <label class="text-sm sm:col-span-2">Nombre o razón social
                    <input wire:model="form.name" class="mt-1 w-full rounded border border-slate-300 px-2 py-1.5">
                    @error('form.name') <span class="text-xs text-red-600">{{ $message }}</span> @enderror
                </label>
                <label class="text-sm">Tipo
                    <select wire:model="form.kind" class="mt-1 w-full rounded border border-slate-300 px-2 py-1.5">
                        @foreach (ClientKind::cases() as $case)
                            <option value="{{ $case->value }}">{{ $case->label() }}</option>
                        @endforeach
                    </select>
                </label>
                <label class="text-sm">NIF
                    <input wire:model="form.tax_id" class="mt-1 w-full rounded border border-slate-300 px-2 py-1.5">
                    @error('form.tax_id') <span class="text-xs text-red-600">{{ $message }}</span> @enderror
                </label>
                <label class="text-sm">Email
                    <input type="email" wire:model="form.email" class="mt-1 w-full rounded border border-slate-300 px-2 py-1.5">
                    @error('form.email') <span class="text-xs text-red-600">{{ $message }}</span> @enderror
                </label>
                <label class="text-sm">Teléfono
                    <input wire:model="form.phone" class="mt-1 w-full rounded border border-slate-300 px-2 py-1.5">
                    @error('form.phone') <span class="text-xs text-red-600">{{ $message }}</span> @enderror
                </label>
            </div>
        </x-slot:body>
        <x-slot:footer>
            <button type="button" data-wm-dismiss class="rounded border border-slate-300 px-4 py-2 text-sm hover:bg-slate-50">Cancelar</button>
            <button class="rounded bg-indigo-700 px-4 py-2 text-sm font-medium text-white hover:bg-indigo-800">Guardar cliente</button>
        </x-slot:footer>
    </x-wiremodal>
</div>
