<?php

use App\Livewire\Account\Index as AccountIndex;
use App\Livewire\Auth\TwoFactorSetup;
use App\Livewire\Dashboard\ForecastSummary;
use App\Livewire\Settings\Index as SettingsIndex;
use Illuminate\Support\Facades\Route;

// Доступна залогиненным, но ещё не подтвердившим TOTP - сама на себя
// не навешивает two-factor-enabled (иначе редирект зациклится).
Route::middleware('auth')->group(function () {
    Route::get('/two-factor-setup', TwoFactorSetup::class)->name('two-factor.setup');
});

Route::middleware(['auth', 'two-factor-enabled'])->group(function () {
    Route::get('/', ForecastSummary::class)->name('dashboard');
    Route::get('/settings', SettingsIndex::class)->name('settings');
    Route::get('/account', AccountIndex::class)->name('account');
});
