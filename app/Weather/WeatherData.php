<?php

namespace App\Weather;

final class WeatherData
{
    public function __construct(
        public readonly string $city,
        public readonly float $temperature,
        public readonly string $description,
        public readonly int $timestamp
    ) {}

    public function toArray(string $source): array
    {
        return [
            'city' => $this->city,
            'temperature' => $this->temperature,
            'weather_description' => $this->description,
            'timestamp' => $this->timestamp,
            'source' => $source,
        ];
    }
}
