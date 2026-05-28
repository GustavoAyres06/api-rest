<?php

use Illuminate\Support\Facades\Route;
use App\Http\Controllers\TermooController;

// Rota padrão do Laravel (página inicial)
Route::get('/', function () {
    return view('welcome');
});

// Agrupa todas as rotas necessárias com o prefixo /api que o site do professor usa
Route::prefix('api')->group(function () {
    
    // Rota padrão exigida pelo enunciado
    Route::post('/iniciar-jogo', [TermooController::class, 'iniciarJogo']);
    Route::post('/validar-tentativa', [TermooController::class, 'validarTentativa']);

    // Rotas de segurança caso você digite a URL inteira por engano no campo do site
    Route::post('/iniciar-jogo/iniciar-jogo', [TermooController::class, 'iniciarJogo']);
    Route::post('/validar-tentativa/validar-tentativa', [TermooController::class, 'validarTentativa']);
});