<?php

use App\Livewire\Dashboard\ForecastSummary;
use App\Livewire\Nlq\Ask;
use App\Livewire\Settings\Index as SettingsIndex;
use Illuminate\Support\Facades\Route;

Route::get('/', ForecastSummary::class)->name('dashboard');
Route::get('/ask', Ask::class)->name('ask');
Route::get('/settings', SettingsIndex::class)->name('settings');
