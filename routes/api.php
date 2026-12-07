<?php

use App\Http\Controllers\Api\V1\AuthController;
use App\Http\Controllers\Api\V1\ClimaController;
use App\Http\Controllers\Api\V1\DepartamentoController;
use App\Http\Controllers\Api\V1\ReservationController;
use App\Http\Controllers\Api\V1\CategoryController;
use App\Http\Controllers\Api\V1\RoomController;
use App\Http\Controllers\Api\V1\ResumenController;
use Illuminate\Support\Facades\Route;
use App\Http\Controllers\Api\V1\RegisterController;
use App\Http\Controllers\Api\V1\ReservationConflictController;

Route::prefix('v1')->name('api.v1.')->group(function () {

    // Públicas
    Route::post('login', [AuthController::class, 'login'])->middleware('throttle:login');
    Route::post('/register', [RegisterController::class, 'register'])->middleware('throttle:6,1');

    Route::get('/', fn () => response()->json([
        'nombre' => 'API de gestión hotelera',
        'version' => 'v1',
        'documentacion' => url('/docs/api'),
    ], 200, [], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES));

    // Protegidas con token
    Route::middleware(['auth:sanctum', 'throttle:api'])->group(function () {
        Route::post('logout', [AuthController::class, 'logout']);
        Route::get('me', [AuthController::class, 'me']);

        Route::get('departamentos', [DepartamentoController::class, 'index']);
        Route::get('departamentos/{id}/ciudades', [DepartamentoController::class, 'ciudades']);
        Route::get('clima', [ClimaController::class, 'show']);
        Route::apiResource('reservations', ReservationController::class);
        Route::apiResource('categories', CategoryController::class);
        Route::apiResource('rooms', RoomController::class);
        Route::get('resumen', ResumenController::class)->middleware('admin.api');

        Route::get('/reservation-conflicts', [ReservationConflictController::class, 'index']);
    });
});
