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
        $dates = CanteenMeal::whereDate('date', '>=', today())
            ->orderBy('date')
            ->get()
            ->groupBy(fn($meal) => $meal->date->format('Y-m-d'))
            ->map(fn($d) => \Carbon\Carbon::parse($d));
        $page = request()->get('page', 1);
        $perPage = 1;
        $paginatedDates = new \Illuminate\Pagination\LengthAwarePaginator(
            $dates->forPage($page, $perPage),
            $dates->count(),
            $perPage,
            $page,
            ['path' => request()->url(), 'query' => request()->query()]
        );
        return CanteenDayResource::collection($paginatedDates);
    }
}
