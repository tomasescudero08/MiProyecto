<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Services\ColombiaApiService;

class DepartamentoController extends Controller
{
    public function index(ColombiaApiService $servicio)
    {
        $departamentos = $servicio->departamentos();

        if ($departamentos === null) {
            return response()->json([
                'message' => 'El servicio de departamentos no está disponible. Intenta más tarde.',
            ], 503);
        }

        return response()->json(['data' => $departamentos]);
    }

    public function ciudades(int $id, ColombiaApiService $servicio)
    {
        $ciudades = $servicio->ciudades($id);

        if ($ciudades === null) {
            return response()->json([
                'message' => 'El servicio de ciudades no está disponible. Intenta más tarde.',
            ], 503);
        }

        return response()->json(['data' => $ciudades]);
    }
}