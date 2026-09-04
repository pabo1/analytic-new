<?php

use App\Http\Controllers\Api\AiAgentController;
use Illuminate\Support\Facades\Route;

// auth (guard "web") - не auth:sanctum: сессия из статeful-cookie (см.
// bootstrap/app.php statefulApi() + config/sanctum.php), не bearer-токен.
Route::middleware(['auth', 'two-factor-enabled'])->group(function () {
    Route::post('/ai/ask', [AiAgentController::class, 'ask']);
    Route::get('/ai/history', [AiAgentController::class, 'history']);
});
