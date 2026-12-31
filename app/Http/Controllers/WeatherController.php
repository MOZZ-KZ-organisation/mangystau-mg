<?php

namespace App\Http\Controllers;

use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use Throwable;

/** Прогноз по объектам из config/weather.php. Данные OpenWeather */
class WeatherController extends Controller
{
    public function index(Request $request)
    {
        abort_unless(config('weather.key'), 503, 'Прогноз погоды не настроен.');
        $lang = $request->query('lang') === 'kz' ? 'kz' : 'ru';

        $data = [];
        foreach (config('weather.places') as $code => $place) {
            $forecast = $this->forecast($code, $place, $lang);
            if ($forecast) {
                $data[] = ['code' => $code, 'name' => $place["name_$lang"]] + $forecast;
            }
        }
        abort_if(! $data, 503, 'Прогноз погоды временно недоступен.');

        return response()->json(['source' => 'OpenWeather', 'data' => $data]);
    }

    private function forecast(string $code, array $place, string $lang): ?array
    {
        $key = "weather:$code:$lang";
        if ($fresh = Cache::get($key)) {
            return $fresh;
        }
        try {
            $list = Http::timeout(5)->get('https://api.openweathermap.org/data/2.5/forecast', [
                'lat' => $place['lat'], 'lon' => $place['lon'], 'lang' => $lang,
                'units' => 'metric', 'appid' => config('weather.key'),
            ])->throw()->json('list');
            $result = $this->shape($list);
        } catch (Throwable $e) {
            // Адрес запроса содержит ключ, поэтому текст ошибки в лог не пишем
            logger()->warning("Погода для $code не получена: " . $e::class);

            // Лучше прежний прогноз с его временем, чем пустой экран
            return Cache::get("$key:last");
        }
        Cache::put($key, $result, now()->addMinutes(30));
        Cache::put("$key:last", $result, now()->addHours(12));

        return $result;
    }

    private function shape(array $list): array
    {
        $point = fn (array $p) => [
            'temperature' => (int) round($p['main']['temp']),
            'description' => $p['weather'][0]['description'] ?? '',
            'icon' => $p['weather'][0]['icon'] ?? null,
            'wind_speed' => round($p['wind']['speed'] ?? 0, 1),
        ];
        $local = fn (array $p) => Carbon::createFromTimestamp($p['dt'], config('weather.timezone'));

        $days = collect($list)->groupBy(fn ($p) => $local($p)->toDateString())->map(function ($points, $date) use ($point, $local) {
            // Описание дня берём из отметки, ближайшей к полудню
            $noon = $points->sortBy(fn ($p) => abs($local($p)->hour - 13))->first();

            return [
                'date' => $date,
                'min' => (int) round($points->min('main.temp')),
                'max' => (int) round($points->max('main.temp')),
                'wind_max' => round($points->max('wind.speed'), 1),
                'description' => $point($noon)['description'],
                'icon' => $point($noon)['icon'],
            ];
        })->values()->take(5)->all();

        return ['updated_at' => now()->toIso8601String(), 'now' => $point($list[0]), 'days' => $days];
    }
}
