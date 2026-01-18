<?php

namespace App\Weather;

use Illuminate\Http\Client\ConnectionException;
use Illuminate\Support\Facades\Http;
use RuntimeException;

final class OpenWeatherClient
{
    public function fetchByCity(string $city): WeatherData
    {
        $key = config('services.openweather.key');

        if ($key === '') {
            throw new RuntimeException('OpenWeather API key is not configured.');
        }

        $baseUrl = rtrim(config('services.openweather.base_url'), '/');
        $units = config('services.openweather.units', 'metric');
        $timeout = (int) config('services.openweather.timeout', 5);

        try {
            $res = Http::baseUrl($baseUrl)
                ->timeout($timeout)
                ->retry(2, 200)
                ->get('/weather', [
                    'q' => $city,
                    'appid' => $key,
                    'units' => $units,
                ]);
        } catch (ConnectionException $e) {
            throw new RuntimeException('Unable to reach weather provider.');
        }

        if ($res->status() === 404) {
            throw new RuntimeException('City not found.');
        }

        if (!$res->successful()) {
            throw new RuntimeException('Weather provider returned an error.');
        }

        $json = $res->json();

        $temp = data_get($json, 'main.temp');
        $desc = data_get($json, 'weather.0.description');
        $name = data_get($json, 'name', $city);
        $dt   = data_get($json, 'dt');

        if (!is_numeric($temp) || !is_string($desc) || !is_numeric($dt)) {
            throw new RuntimeException('Unexpected response from weather provider.');
        }

        return new WeatherData(
            city: (string) $name,
            temperature: (float) $temp,
            description: $desc,
            timestamp: (int) $dt
        );
    }
}
