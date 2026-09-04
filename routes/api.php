<?php

use App\Http\Controllers\Api\AiAgentController;
use Illuminate\Support\Facades\Route;

Route::post('/ai/ask', [AiAgentController::class, 'ask']);
Route::get('/ai/history', [AiAgentController::class, 'history']);
