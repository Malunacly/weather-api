<?php

namespace App\Http\Controllers;

use App\Weather\OpenWeatherClient;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\Cache;
use RuntimeException;

final class WeatherController extends Controller
{
    public function __construct(private readonly OpenWeatherClient $client) {}

    public function show(string $city): JsonResponse
    {
        $city = $this->normalizeCity($city);
        if ($city === null) {
            return response()->json(['message' => 'Invalid city.'], 422);
        }

        try {
            $data = $this->client->fetchByCity($city);
            return response()->json($data->toArray('external'));
        } catch (RuntimeException $e) {
            return $this->mapError($e->getMessage());
        }
    }

    public function cached(string $city): JsonResponse
    {
        $city = $this->normalizeCity($city);
        if ($city === null) {
            return response()->json(['message' => 'Invalid city.'], 422);
        }

        $cacheKey = 'weather:' . mb_strtolower($city);

        if (Cache::has($cacheKey)) {
            $payload = Cache::get($cacheKey);
            $payload['source'] = 'cache';
            return response()->json($payload);
        }

        try {
            $data = $this->client->fetchByCity($city);
            $payload = $data->toArray('external');

            Cache::put($cacheKey, $payload, now()->addMinutes(10));

            return response()->json($payload);
        } catch (RuntimeException $e) {
            return $this->mapError($e->getMessage());
        }
    }

    private function normalizeCity(string $city): ?string
    {
        $city = trim($city);
        if ($city === '' || mb_strlen($city) > 80) {
            return null;
        }
        return $city;
    }

    private function mapError(string $message): JsonResponse
    {
        return match ($message) {
            'City not found.' => response()->json(['message' => $message], 404),
            'Unable to reach weather provider.' => response()->json(['message' => $message], 503),
            'OpenWeather API key is not configured.' => response()->json(['message' => $message], 500),
            default => response()->json(['message' => $message], 502),
        };
    }
}
