<?php

namespace App\Services;

use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\Client\RequestException;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

class ColombiaApiService
{
    private const BASE_URL = 'https://api-colombia.com/api/v1';

    public function departamentos(): ?array
    {
        return Cache::remember('colombia.departamentos', now()->addDay(), function () {
            return $this->consultar('/Department', 'departamentos');
        });
    }

    public function ciudades(int $departamentoId): ?array
    {
        return Cache::remember("colombia.departamentos.{$departamentoId}.ciudades", now()->addDay(), function () use ($departamentoId) {
            return $this->consultar("/Department/{$departamentoId}/cities", 'ciudades');
        });
    }

    private function consultar(string $ruta, string $recurso): ?array
    {
        try {
            $respuesta = Http::baseUrl(self::BASE_URL)
                ->acceptJson()
                ->timeout(5) // espera máxima de 5 segundos
                ->retry(3, 200, function ($e) {
                    // solo reintenta si es un fallo de conexión o un error 5xx
                    return $e instanceof ConnectionException
                        || ($e instanceof RequestException && $e->response->serverError());
                })
                ->get($ruta)
                ->throw(); // lanza excepción si la respuesta es 4xx o 5xx

            return collect($respuesta->json())
                ->map(fn ($item) => ['id' => $item['id'], 'nombre' => $item['name']])
                ->sortBy('nombre')
                ->values()
                ->all();
        } catch (ConnectionException|RequestException $e) {
            Log::error("Fallo al consultar {$recurso} en API Colombia", ['error' => $e->getMessage()]);
            report($e); // lo envía a Sentry

            return null;
        }
    }
}