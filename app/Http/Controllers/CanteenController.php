<?php

namespace App\Http\Controllers;

use App\Http\Resources\CanteenDayResource;
use App\Http\Resources\CanteenMenuDayResource;
use App\Models\CanteenMeal;
use App\Models\CanteenMenu;
use Illuminate\Http\Request;

class CanteenController extends Controller
{
    public function index()
    {
        // Берем все CanteenMeal начиная с today, сортируем по дате
        $meals = CanteenMeal::with('items')
            ->whereDate('date', '>=', today())
            ->orderBy('date')
            ->orderBy('type')
            ->get()
            ->groupBy(fn($meal) => $meal->date->format('Y-m-d')); // группируем по дате

        $page = request()->get('page', 1);
        $perPage = 1;

        $paginated = new \Illuminate\Pagination\LengthAwarePaginator(
            $meals->slice(($page - 1) * $perPage, $perPage),
            $meals->count(),
            $perPage,
            $page,
            ['path' => request()->url(), 'query' => request()->query()]
        );

        return CanteenDayResource::collection($paginated);
    }
}
