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
        $dates = CanteenMeal::whereDate('date','>=',today())
            ->orderBy('date')
            ->paginate(1);
        return CanteenDayResource::collection($dates);
    }
}
