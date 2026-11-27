<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Services\ClimaService;

class ClimaController extends Controller
{
    public function show(ClimaService $servicio)
    {
        $clima = $servicio->actual();

        if ($clima === null) {
            return response()->json([
                'message' => 'El servicio del clima no está disponible. Intenta más tarde.',
            ], 503);
        }

        return response()->json(['data' => $clima]);
    }
}