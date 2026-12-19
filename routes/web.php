<?php

use Illuminate\Support\Facades\Route;

Route::view('/', 'welcome')->name('home');

Route::middleware(['auth', 'verified'])->group(function () {
    Route::view('dashboard', 'dashboard')->name('dashboard');
    Route::livewire('users', 'pages::users.index')
        ->middleware('can:users.manage')
        ->name('users.index');

    Route::livewire('reference-data', 'pages::reference-data.index')
    ->middleware('can:reference-data.manage')
    ->name('reference-data.index');

    Route::livewire('staff', 'pages::staff.index')
    ->middleware('can:staff.view')
    ->name('staff.index');

    Route::livewire('staff/create', 'pages::staff.form')
    ->middleware('can:staff.create')
    ->name('staff.create');

    Route::livewire('staff/{staffId}/edit', 'pages::staff.form')
        ->whereNumber('staffId')
        ->middleware('can:staff.update')
        ->name('staff.edit');

    Route::livewire('staff/{staffId}', 'pages::staff.show')
        ->whereNumber('staffId')
        ->middleware('can:staff.view')
        ->name('staff.show');
});

require __DIR__.'/settings.php';
