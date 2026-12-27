<?php

namespace App\Http\Controllers;

use App\Models\ScannerGrant;
use App\Models\UserDevice;
use Illuminate\Http\Request;
use Laravel\Sanctum\PersonalAccessToken;

/** Где сотрудник может сканировать с телефона. Сама проверка кодов — в TerminalController */
class ScannerController extends Controller
{
    public function index(Request $request)
    {
        $user = $request->user();
        $token = $user->currentAccessToken();
        $isAllowed = $token instanceof PersonalAccessToken && UserDevice::ofToken($token) && ! $user->pass_blocked_at;

        return response()->json(['data' => $isAllowed
            ? ScannerGrant::with('terminal')->where('user_id', $user->id)->activeAt(now())
                ->whereHas('terminal', fn ($q) => $q->whereNull('blocked_at'))->get()
                ->map(fn (ScannerGrant $grant) => [
                    'id' => $grant->terminal->id,
                    'name' => $grant->terminal->name,
                    'type' => $grant->terminal->type,
                    'expires_at' => $grant->ends_at?->getTimestamp(),
                ])->sortBy('name')->values()
            : []]);
    }
}
