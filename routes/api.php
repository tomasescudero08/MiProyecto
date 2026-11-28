<?php

use App\Http\Controllers\Api\V1\AuthController;
use App\Http\Controllers\Api\V1\ClimaController;
use App\Http\Controllers\Api\V1\DepartamentoController;
use App\Http\Controllers\Api\V1\ReservationController;
use Illuminate\Support\Facades\Route;
use Illuminate\Http\Request;


Route::prefix('v1')->group(function () {

    // Públicas
    Route::post('login', [AuthController::class, 'login']);

    // Protegidas con token
    Route::middleware('auth:sanctum')->group(function () {
        Route::post('logout', [AuthController::class, 'logout']);
        Route::get('me', [AuthController::class, 'me']);

        Route::get('departamentos', [DepartamentoController::class, 'index']);
        Route::get('departamentos/{id}/ciudades', [DepartamentoController::class, 'ciudades']);
        Route::get('clima', [ClimaController::class, 'show']);
        Route::post('reservations', [ReservationController::class, 'store']);
    });
});

Route::get('v1/debug-auth', function (Request $request) {
    return [
        'header_authorization' => $request->header('Authorization') ? 'recibido' : 'no recibido',
        'bearer_token' => $request->bearerToken() ? 'recibido' : 'no recibido',
    ];
});