<?php

use App\Livewire\Dashboard\ForecastSummary;
use App\Livewire\Settings\Index as SettingsIndex;
use Illuminate\Support\Facades\Route;

Route::get('/', ForecastSummary::class)->name('dashboard');
Route::get('/settings', SettingsIndex::class)->name('settings');
