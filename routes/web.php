<?php

use Illuminate\Support\Facades\Route;

Route::livewire('/', 'pages::agenda')->name('agenda');
Route::livewire('/expedientes', 'pages::matters')->name('matters');
Route::livewire('/expedientes/{matter}', 'pages::matter')->name('matter');
Route::livewire('/clientes', 'pages::clients')->name('clients');
Route::livewire('/festivos', 'pages::holidays')->name('holidays');
