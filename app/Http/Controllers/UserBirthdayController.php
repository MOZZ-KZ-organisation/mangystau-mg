<?php

namespace App\Http\Controllers;

use App\Http\Resources\UserBirthdayListResource;
use App\Http\Resources\UserBirthdayResource;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Http\Request;

class UserBirthdayController extends Controller
{
    public function today()
    {
        $today = Carbon::today();
        $query = User::query()->whereNull('access_blocked_at')
            ->whereMonth('birth_date', $today->month)
            ->whereDay('birth_date', $today->day);
        $count = (clone $query)->count();
        $users = (clone $query)->take(3)->get();
        return response()->json([
            'count' => $count,
            'avatars' => UserBirthdayResource::collection($users),
        ]);
    }

    public function list()
    {
        $today = Carbon::today();
        $users = User::query()->whereNull('access_blocked_at')
            ->with('subdivision')
            ->whereMonth('birth_date', $today->month)
            ->whereDay('birth_date', $today->day)
            ->orderBy('name')->get();
        return UserBirthdayListResource::collection($users);
    }
}