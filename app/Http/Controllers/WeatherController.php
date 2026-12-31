<?php

namespace App\Http\Controllers;

use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use Throwable;

/** Прогноз по объектам из config/weather.php. Данные MET Norway (лицензия CC BY 4.0), без ключа */
class WeatherController extends Controller
{
    public function index(Request $request)
    {
        $lang = $request->query('lang') === 'kz' ? 'kz' : 'ru';

        $data = [];
        foreach (config('weather.places') as $code => $place) {
            $forecast = $this->forecast($code, $place, $lang);
            if ($forecast) {
                $data[] = ['code' => $code, 'name' => $place["name_$lang"]] + $forecast;
            }
        }
        abort_if(! $data, 503, 'Прогноз погоды временно недоступен.');

        return response()->json(['source' => 'MET Norway', 'data' => $data]);
    }

    private function forecast(string $code, array $place, string $lang): ?array
    {
        $series = $this->series($code, $place);

        return $series ? $this->shape($series['list'], $series['updated_at'], $lang) : null;
    }

    /** Ответ сервиса один на оба языка. Правила MET: называть себя и не спрашивать лишний раз */
    private function series(string $code, array $place): ?array
    {
        $key = "weather:$code";
        $last = Cache::get($key);
        if ($last && $last['expires'] > now()->getTimestamp()) {
            return $last;
        }
        try {
            $headers = ['User-Agent' => config('weather.user_agent')];
            if (! empty($last['modified'])) {
                $headers['If-Modified-Since'] = $last['modified'];
            }
            $response = Http::timeout(5)->withHeaders($headers)->get(
                'https://api.met.no/weatherapi/locationforecast/2.0/compact',
                ['lat' => $place['lat'], 'lon' => $place['lon']]
            );
            if ($response->status() !== 304) {
                $response->throw();
                $last = [
                    'list' => $response->json('properties.timeseries') ?: throw new \RuntimeException('Пустой прогноз'),
                    'modified' => $response->header('Last-Modified'),
                ];
            }
        } catch (Throwable $e) {
            logger()->warning("Погода для $code не получена: " . $e->getMessage());

            // Лучше прежний прогноз с его временем, чем пустой экран
            return $last;
        }
        $expires = strtotime($response->header('Expires')) ?: 0;
        $last['expires'] = max($expires, now()->addMinutes(30)->getTimestamp());
        $last['updated_at'] = now()->toIso8601String();
        Cache::put($key, $last, now()->addHours(12));

        return $last;
    }

    private function shape(array $list, string $updated, string $lang): array
    {
        $local = fn (array $p) => Carbon::parse($p['time'])->setTimezone(config('weather.timezone'));
        $temp = fn (array $p) => $p['data']['instant']['details']['air_temperature'];
        $wind = fn (array $p) => round($p['data']['instant']['details']['wind_speed'] ?? 0, 1);
        $sky = function (array $p) use ($lang) {
            $data = $p['data'];
            $icon = $data['next_1_hours']['summary']['symbol_code']
                ?? $data['next_6_hours']['summary']['symbol_code']
                ?? $data['next_12_hours']['summary']['symbol_code'] ?? null;

            return ['description' => $this->describe($icon, $lang), 'icon' => $icon];
        };

        // Пока прогноз свежий, в нём могут быть уже прошедшие часы
        $hourAgo = now()->subHour()->getTimestamp();
        $list = collect($list)->filter(fn ($p) => Carbon::parse($p['time'])->getTimestamp() > $hourAgo)->values();

        $days = $list->groupBy(fn ($p) => $local($p)->toDateString())->map(function ($points, $date) use ($local, $temp, $wind, $sky) {
            // Описание дня берём из отметки, ближайшей к часу дня
            $noon = $points->sortBy(fn ($p) => abs($local($p)->hour - 13))->first();

            return [
                'date' => $date,
                'min' => (int) round($points->min($temp)),
                'max' => (int) round($points->max($temp)),
                'wind_max' => $points->max($wind),
            ] + $sky($noon);
        })->values()->take(5)->all();

        $first = $list->first();

        return [
            'updated_at' => $updated,
            'now' => $first ? ['temperature' => (int) round($temp($first)), 'wind_speed' => $wind($first)] + $sky($first) : null,
            'days' => $days,
        ];
    }

    /** Код вида «lightrainshowers_day» в слова на двух языках */
    private function describe(?string $symbol, string $lang): string
    {
        if (! $symbol) {
            return '';
        }
        $code = explode('_', $symbol)[0];
        $words = [
            'thunder' => ['Гроза', 'Найзағай'], 'sleet' => ['Мокрый снег', 'Қарлы жаңбыр'],
            'snow' => ['Снег', 'Қар'], 'rain' => ['Дождь', 'Жаңбыр'], 'fog' => ['Туман', 'Тұман'],
            'partlycloudy' => ['Переменная облачность', 'Ауыспалы бұлтты'], 'cloudy' => ['Облачно', 'Бұлтты'],
            'fair' => ['Малооблачно', 'Аздаған бұлт'], 'clearsky' => ['Ясно', 'Ашық'],
        ];
        foreach ($words as $part => $titles) {
            if (str_contains($code, $part)) {
                return $titles[$lang === 'kz' ? 1 : 0];
            }
        }

        return '';
    }
}
