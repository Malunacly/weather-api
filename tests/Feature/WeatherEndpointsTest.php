<?php

namespace Tests\Feature;

use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class WeatherEndpointsTest extends TestCase
{
    public function test_weather_returns_external_source(): void
    {
        Http::fake([
            '*' => Http::response([
                'name' => 'Manila',
                'main' => ['temp' => 27.76],
                'weather' => [['description' => 'few clouds']],
                'dt' => 1700000000,
            ], 200),
        ]);

        $res = $this->getJson('/api/weather/Manila');

        $res->assertOk()->assertJson([
            'city' => 'Manila',
            'temperature' => 27.76,
            'weather_description' => 'few clouds',
            'timestamp' => 1700000000,
            'source' => 'external',
        ]);
    }

    public function test_cached_endpoint_returns_cache_source_on_second_request(): void
    {
        Cache::flush();

        Http::fake([
            '*' => Http::response([
                'name' => 'Manila',
                'main' => ['temp' => 27.0],
                'weather' => [['description' => 'clear sky']],
                'dt' => 1700001111,
            ], 200),
        ]);

        $first = $this->getJson('/api/weather/Manila/cached');
        $first->assertOk()->assertJson(['source' => 'external']);

        // if it calls external again, fail it; cache should prevent that
        Http::fake(['*' => Http::response([], 500)]);

        $second = $this->getJson('/api/weather/Manila/cached');
        $second->assertOk()->assertJson(['source' => 'cache']);
    }
}
