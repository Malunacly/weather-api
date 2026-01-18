# Weather API (Laravel)

Small Laravel API that integrates with OpenWeatherMap.

## Endpoints

### GET `/api/weather/{city}`
Fetches live weather data from OpenWeatherMap.

Response:
- `city`
- `temperature`
- `weather_description`
- `timestamp`
- `source` = `external`

### GET `/api/weather/{city}/cached`
Same response shape, cached for 10 minutes.
- `source` = `cache` when served from cache

## Setup

```bash
composer install
cp .env.example .env
php artisan key:generate
