<?php

use App\Http\Controllers\AnexoController;
use App\Http\Controllers\CadastroExternoController;
use App\Http\Controllers\CadastroExternoRecusaController;
use App\Http\Controllers\CarteirinhaController;
use App\Http\Controllers\QuantidadeController;
use App\Http\Controllers\StatusController;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| API Routes
|--------------------------------------------------------------------------
|
| Here is where you can register API routes for your application. These
| routes are loaded by the RouteServiceProvider and all of them will
| be assigned to the "api" middleware group. Make something great!
|
*/

Route::get('/health', fn () => response()->json([
    'success' => true,
    'message' => 'API disponível.',
]))->name('health');

Route::prefix('carteirinha')->middleware(['auth.external'])->controller(CarteirinhaController::class)->group(function () {
    Route::get('/', 'index');
    Route::get('/mostrar', 'show');
    Route::get('/foto', 'getPhoto');
    Route::get('/externa/{cpf}', 'externa');
    Route::post('/salvar', 'store');
    Route::delete('/deletar/{id?}', 'destroy');
    Route::put('/atualizar', 'update');
    Route::get('/impressao_massa', 'bulk');
    Route::post('/imprimir', 'print');
    Route::get('/{uuid}', 'getByUuid');
});

Route::prefix('anexos')->middleware(['auth.external'])->controller(AnexoController::class)->group(function () {
    Route::post('/salvar/{id}', 'store');
    Route::get('/mostrar/{id}', 'show');
    Route::post('/atualizar/{id}', 'update');
    Route::delete('/deletar/{id}', 'delete');
});

Route::prefix('quantidade')->middleware(['auth.external'])->controller(QuantidadeController::class)->group(function () {
    Route::get('/cargos', 'cargos');
    Route::get('/status', 'status');
    Route::get('/impressas', 'impressas');
    Route::get('/novas', 'novas');
    Route::get('/externa', 'externa');
    Route::get('/carteira', 'carteira');
});

Route::prefix('cadastro_externo')->middleware(['throttle:20,1'])->controller(CadastroExternoController::class)->group(function () {
    Route::post('/salvar', 'store');

    Route::middleware('auth.external')->group(function () {
        Route::get('/', 'index');
        Route::post('/mostrar', 'show');
        Route::post('/atualizar', 'update');
        Route::delete('/deletar/{id}', 'destroy');
        Route::get('/solicitacao/{id}', 'showById');
        Route::post('/aceitar', 'accept');
    });
});

Route::prefix('status')->middleware(['auth.external'])->controller(StatusController::class)->group(function () {
    Route::post('/salvar', 'store');
    Route::get('/mostrar/{id}', 'show');
    Route::put('/atualizar/{id}', 'update');
    Route::get('/', 'index');
});

Route::prefix('cadastro_externo_recusa')->middleware(['auth.external'])->controller(CadastroExternoRecusaController::class)->group(function () {
    Route::post('/salvar', 'store');
    Route::get('/mostrar/{id}', 'show');
});
