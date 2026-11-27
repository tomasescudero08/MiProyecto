<?php

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;
use App\Http\Controllers\Api\V1\DepartamentoController;
use App\Http\Controllers\Api\V1\ClimaController;
use App\Http\Controllers\Api\V1\ReservationController as ApiReservationController;


Route::get('/user', function (Request $request) {

Route::post('reservations', [ApiReservationController::class, 'store']);
    return $request->user();
})->middleware('auth:sanctum');


Route::prefix('v1')->group(function () {
    Route::get('departamentos', [DepartamentoController::class, 'index']);
    Route::get('departamentos/{id}/ciudades', [DepartamentoController::class, 'ciudades']);
    Route::get('clima', [ClimaController::class, 'show']);

    Route::middleware('auth:sanctum')->group(function () {
        // Aquí irán me, logout y los CRUD
    });

});