<?php

use Illuminate\Support\Facades\Route;
use App\Http\Controllers\TermooController;

// Rota de Iniciar (já funciona)
Route::post('/jogos', [TermooController::class, 'iniciarJogo']);

// Rota de Validação (Cobre todas as variações possíveis para matar o 404)
Route::post('/jogos/{id}/tentativas', [TermooController::class, 'validarTentativa']);
Route::post('/jogos/{id}/tentativa', [TermooController::class, 'validarTentativa']);