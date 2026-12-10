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
use App\Http\Controllers\Api\V2\ReservationController as ReservationControllerV2;
use App\Http\Controllers\Api\V1\ReportController;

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

        Route::get('reports/reservations/excel', [ReportController::class, 'excel']);
         Route::get('reports/reservations/pdf', [ReportController::class, 'pdf']);
    });
});

Route::prefix('v2')->name('api.v2.')->group(function () {

    Route::get('/', fn () => response()->json([
        'nombre' => 'API de gestión hotelera',
        'version' => 'v2',
        'documentacion' => url('/docs/v2'),
    ], 200, [], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES));

    // Protegidas con el mismo token de la v1
    Route::middleware(['auth:sanctum', 'throttle:api'])->group(function () {
        Route::get('reservations', [ReservationControllerV2::class, 'index']);
        Route::get('reservations/{reservation}', [ReservationControllerV2::class, 'show']);
    });
});

