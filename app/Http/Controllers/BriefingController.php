<?php

namespace App\Http\Controllers;

use App\Models\Briefing;
use App\Models\BriefingCompletion;
use Illuminate\Http\Request;

class BriefingController extends Controller
{
    public function index(Request $request)
    {
        $lang = $request->query('lang') === 'kz' ? 'kz' : 'ru';
        $done = BriefingCompletion::where('user_id', $request->user()->id)
            ->orderBy('completed_at')->get()->keyBy('briefing_id');

        $items = Briefing::where('is_active', true)->latest('id')->get()
            ->map(function (Briefing $b) use ($done, $lang) {
                $last = $done->get($b->id);

                return [
                    'id' => $b->id,
                    'title' => $b->{"title_$lang"},
                    'content' => $b->{"content_$lang"},
                    'status' => $b->statusFor($last),
                    'completed_at' => $last?->completed_at->toIso8601String(),
                    'expires_at' => $b->expiresAt($last)?->toIso8601String(),
                ];
            });

        return response()->json(['data' => $items]);
    }

    public function complete(Request $request, Briefing $briefing)
    {
        abort_unless($briefing->is_active, 404);
        $mine = ['briefing_id' => $briefing->id, 'user_id' => $request->user()->id];

        // Повторный запрос при действующем инструктаже ничего не добавляет
        $last = BriefingCompletion::where($mine)->latest('completed_at')->first();
        if ($briefing->statusFor($last) !== 'done') {
            BriefingCompletion::create($mine + ['completed_at' => now()]);
        }

        return response()->json(['message' => 'OK']);
    }
}
