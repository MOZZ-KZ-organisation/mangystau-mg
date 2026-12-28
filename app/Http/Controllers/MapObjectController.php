<?php

namespace App\Http\Controllers;

use App\Models\MapObject;

class MapObjectController extends Controller
{
    /** Оба языка сразу, чтобы сохранённый список работал без связи после смены языка */
    public function index()
    {
        return response()->json(['data' => MapObject::where('is_active', true)->orderBy('name_ru')->orderBy('id')->get([
            'id', 'type', 'name_ru', 'name_kz', 'description_ru', 'description_kz', 'phone', 'latitude', 'longitude',
        ])]);
    }
}
