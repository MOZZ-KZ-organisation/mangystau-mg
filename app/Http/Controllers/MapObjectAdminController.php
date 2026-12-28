<?php

namespace App\Http\Controllers;

use App\Models\MapObject;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

/** Справочник объектов для карты в приложении */
class MapObjectAdminController extends Controller
{
    public function index(Request $request)
    {
        $this->allow($request);

        return $this->page(null);
    }

    public function edit(Request $request, MapObject $object)
    {
        $this->allow($request);

        return $this->page($object);
    }

    public function store(Request $request)
    {
        $this->allow($request);
        MapObject::create($this->validated($request));

        return $this->saved('Объект добавлен');
    }

    public function update(Request $request, MapObject $object)
    {
        $this->allow($request);
        $object->update($this->validated($request));

        return $this->saved('Объект сохранён');
    }

    public function toggle(Request $request, MapObject $object)
    {
        $this->allow($request);
        $object->update(['is_active' => ! $object->is_active]);

        return $this->saved($object->is_active ? 'Сотрудники видят объект' : 'Объект скрыт');
    }

    private function page(?MapObject $object)
    {
        return view('admin.map-objects', [
            'object' => $object,
            'objects' => MapObject::orderBy('name_ru')->orderBy('id')->paginate(50),
        ]);
    }

    private function validated(Request $request): array
    {
        $data = $request->validate([
            'type' => ['required', Rule::in(array_keys(MapObject::TYPES))],
            'name_ru' => 'required|string|max:150',
            'name_kz' => 'required|string|max:150',
            'description_ru' => 'nullable|required_with:description_kz|string|max:1000',
            'description_kz' => 'nullable|required_with:description_ru|string|max:1000',
            'phone' => ['nullable', 'string', 'max:30', 'regex:/^\+?[\d\s()-]{3,}$/'],
            'coordinates' => 'required|string|max:60',
        ], [
            'type.*' => 'Выберите вид объекта',
            'description_ru.required_with' => 'Описание нужно на двух языках',
            'description_kz.required_with' => 'Описание нужно на двух языках',
            'phone.*' => 'Телефон — только цифры, пробелы, скобки, дефис и плюс в начале',
        ]);
        [$latitude, $longitude] = $this->coordinates($data['coordinates']);
        unset($data['coordinates']);

        return $data + ['latitude' => $latitude, 'longitude' => $longitude];
    }

    /** Две координаты в одной строке, как их копируют из карт: «43.651234, 51.172345» */
    private function coordinates(string $value): array
    {
        $number = '(-?\d{1,3}(?:\.\d+)?)';
        if (! preg_match("/^\s*$number(?:\s*[,;]\s*|\s+)$number\s*$/u", $value, $match)) {
            throw ValidationException::withMessages(['coordinates' => 'Координаты — два числа через запятую, например 43.651234, 51.172345']);
        }
        [$latitude, $longitude] = [(float) $match[1], (float) $match[2]];
        // Границы Казахстана: так видно, что числа перепутаны местами или в них опечатка
        if ($latitude < 40 || $latitude > 56 || $longitude < 46 || $longitude > 88) {
            throw ValidationException::withMessages(['coordinates' => 'Точка не в Казахстане. Сначала широта (около 43), потом долгота (около 51)']);
        }

        return [$latitude, $longitude];
    }

    private function saved(string $message)
    {
        return redirect()->route('admin.map-objects')->with(['message' => $message, 'alert-type' => 'success']);
    }

    private function allow(Request $request): void
    {
        abort_unless($request->user()->hasPermission('browse_map_objects'), 403);
    }
}
