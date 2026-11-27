<?php

namespace App\Services;

use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\Client\RequestException;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

class ClimaService
{
    public function actual(): ?array
    {
        return Cache::remember('clima.hotel', now()->addMinutes(30), function () {
            try {
                $respuesta = Http::baseUrl('https://api.open-meteo.com/v1')
                
                    ->acceptJson()
                    ->timeout(5)
                    ->retry(3, 200, function ($e) {
                        return $e instanceof ConnectionException
                            || ($e instanceof RequestException && $e->response->serverError());
                    })
                    ->get('/forecast', [
                        'latitude'  => config('hotel.latitud'),
                        'longitude' => config('hotel.longitud'),
                        'current'   => 'temperature_2m,weather_code',
                    ])
                    ->throw();

                return [
                    'temperatura_c' => $respuesta->json('current.temperature_2m'),
                    'codigo_clima'  => $respuesta->json('current.weather_code'),
                ];
            } catch (ConnectionException|RequestException $e) {
                Log::error('Fallo al consultar Open-Meteo', ['error' => $e->getMessage()]);
                report($e);

                return null;
            }
        });
    }
}