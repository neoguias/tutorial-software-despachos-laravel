<!DOCTYPE html>
<html lang="es" data-wire-theme="megaflow">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>{{ $title ?? 'Despacho' }} · {{ config('firm.name') }}</title>
    @fonts
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="min-h-screen bg-slate-50 text-slate-800">
    <header class="border-b border-slate-200 bg-white">
        <nav class="mx-auto flex max-w-6xl items-center gap-6 px-4 py-3">
            <span class="font-semibold text-indigo-700">{{ config('firm.name') }}</span>
            <a href="{{ route('agenda') }}" wire:navigate class="text-sm hover:text-indigo-700" wire:current.exact="font-semibold text-indigo-700">Agenda</a>
            <a href="{{ route('matters') }}" wire:navigate class="text-sm hover:text-indigo-700" wire:current="font-semibold text-indigo-700">Expedientes</a>
            <a href="{{ route('clients') }}" wire:navigate class="text-sm hover:text-indigo-700" wire:current="font-semibold text-indigo-700">Clientes</a>
            <a href="{{ route('holidays') }}" wire:navigate class="text-sm hover:text-indigo-700" wire:current="font-semibold text-indigo-700">Festivos</a>
        </nav>
    </header>

    <main class="mx-auto max-w-6xl px-4 py-8">
        {{ $slot }}
    </main>

    <x-wiretoast theme="megaflow" />
</body>
</html>
