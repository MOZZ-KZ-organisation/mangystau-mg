<?php

namespace App\Http\Controllers;

use App\Models\ProductionRecord;
use App\Models\ProductionSite;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

/** Ручной ввод суточной добычи, пока нет обмена с АСУ ТП */
class ProductionAdminController extends Controller
{
    public function index(Request $request)
    {
        $this->allow($request);
        // Сутки вносят, когда они закончились
        $date = $request->has('date') ? $this->date($request) : today()->subDay()->toDateString();

        return view('admin.production', [
            'date' => $date,
            'records' => ProductionRecord::where('date', $date)->get()->keyBy('production_site_id'),
            'daySites' => $this->daySites($date),
            'sites' => ProductionSite::orderBy('name_ru')->get(),
            'days' => ProductionRecord::selectRaw('date, sum(oil_fact) as fact, sum(oil_plan) as plan, count(*) as sites, count(oil_plan) as plans')
                ->groupBy('date')->orderByDesc('date')->paginate(31)->withQueryString(),
        ]);
    }

    public function store(Request $request)
    {
        $this->allow($request);
        $date = $this->date($request);
        $values = $this->values($request, $date);
        DB::transaction(function () use ($values, $date) {
            foreach ($values as $siteId => $value) {
                ProductionRecord::updateOrCreate(['production_site_id' => $siteId, 'date' => $date], $value);
            }
        });

        return $this->saved('Добыча сохранена', ['date' => $date]);
    }

    public function destroy(Request $request)
    {
        $this->allow($request);
        $date = $this->date($request);
        // По одной записи, чтобы удалённые цифры остались в журнале аудита
        DB::transaction(fn () => ProductionRecord::where('date', $date)->get()->each->delete());

        return $this->saved('Данные за день удалены', ['date' => $date]);
    }

    public function storeSite(Request $request)
    {
        $this->allow($request);
        ProductionSite::create($this->validatedSite($request));

        return $this->saved('Объект добавлен');
    }

    public function updateSite(Request $request, ProductionSite $site)
    {
        $this->allow($request);
        $site->update($this->validatedSite($request, $site));

        return $this->saved('Объект сохранён');
    }

    public function toggleSite(Request $request, ProductionSite $site)
    {
        $this->allow($request);
        $site->update(['is_active' => ! $site->is_active]);

        return $this->saved($site->is_active ? 'Объект снова в форме ввода' : 'Объект убран из формы ввода, прошлые данные остались');
    }

    /** Убранный объект нужен в форме того дня, за который по нему есть данные */
    private function daySites(string $date)
    {
        return ProductionSite::where('is_active', true)
            ->orWhereHas('records', fn ($query) => $query->where('date', $date))
            ->orderBy('name_ru')->get();
    }

    private function values(Request $request, string $date): array
    {
        $sites = $this->daySites($date);
        $saved = ProductionRecord::where('date', $date)->pluck('production_site_id');
        $values = $errors = [];
        foreach ($sites as $site) {
            $fact = $this->number($request->input("fact.$site->id"));
            $plan = $this->number($request->input("plan.$site->id"));
            if ($fact === false || $plan === false) {
                $errors["fact.$site->id"] = "$site->name_ru: нужно число тонн, например 8500 или 8500,5";
            } elseif ($fact !== null) {
                $values[$site->id] = ['oil_fact' => $fact, 'oil_plan' => $plan];
            } elseif ($plan !== null || $saved->isEmpty() || $saved->contains($site->id)) {
                // Без одного объекта итог за день был бы занижен. Пропуск можно только объекту, которого в тот день ещё не было
                $errors["fact.$site->id"] = "$site->name_ru: внесите факт. Если добычи не было, поставьте 0";
            }
        }
        if (! $sites->count()) {
            $errors['fact'] = 'Сначала добавьте объекты внизу страницы';
        }
        if ($errors) {
            throw ValidationException::withMessages($errors);
        }

        return $values;
    }

    /** null — пусто, false — не число. «8,500» не принимаем: непонятно, 8,5 это или 8500 */
    private function number(mixed $value): float|false|null
    {
        if ($value === null || $value === '') {
            return null;
        }
        $value = is_string($value) ? str_replace(',', '.', preg_replace('/\s+/u', '', $value)) : '';

        return preg_match('/^\d{1,6}(\.\d{1,2})?$/', $value) ? (float) $value : false;
    }

    private function date(Request $request): string
    {
        return $request->validate(
            ['date' => 'required|date_format:Y-m-d|before_or_equal:today'],
            ['date.*' => 'Выберите дату не позже сегодняшней']
        )['date'];
    }

    private function validatedSite(Request $request, ?ProductionSite $site = null): array
    {
        $unique = fn (string $field) => ['required', 'string', 'max:150', Rule::unique('production_sites', $field)->ignore($site)];

        return $request->validate(['name_ru' => $unique('name_ru'), 'name_kz' => $unique('name_kz')], [
            '*.required' => 'Название нужно на двух языках',
            '*.unique' => 'Такой объект уже есть',
        ]);
    }

    private function saved(string $message, array $query = [])
    {
        return redirect()->route('admin.production', $query)->with(['message' => $message, 'alert-type' => 'success']);
    }

    private function allow(Request $request): void
    {
        abort_unless($request->user()->hasPermission('browse_production'), 403);
    }
}
