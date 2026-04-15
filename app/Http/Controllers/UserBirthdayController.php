<?php

namespace App\Http\Controllers;

use App\Http\Resources\UserBirthdayResource;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Http\Request;

class UserBirthdayController extends Controller
{
    public function today()
    {
        $today = Carbon::today();
        $users = User::query()
            ->whereMonth('birth_date', $today->month)
            ->whereDay('birth_date', $today->day)
            ->take(3)->get();
        $count = User::query()
            ->whereMonth('birth_date', $today->month)
            ->whereDay('birth_date', $today->day)->count();
        return response()->json([
            'count' => $count,
            'users' => UserBirthdayResource::collection($users),
        ]);
    }
}