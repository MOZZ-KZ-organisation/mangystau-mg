<?php

namespace App\Http\Controllers;

use App\Models\SosSignal;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;

class SosController extends Controller
{
    public function store(Request $request)
    {
        $data = $request->validate([
            'client_id' => 'required|uuid',
            'latitude' => 'nullable|required_with:longitude|numeric|between:-90,90',
            'longitude' => 'nullable|required_with:latitude|numeric|between:-180,180',
            'comment' => 'nullable|string|max:500',
            'pressed_at' => 'nullable|date',
        ]);
        if (! empty($data['pressed_at'])) {
            $pressedAt = Carbon::parse($data['pressed_at'])->setTimezone(config('app.timezone'));
            // Часы телефона могут быть сбиты: сигнал из-за этого терять нельзя
            $data['pressed_at'] = $pressedAt->isFuture() || $pressedAt->lt(now()->subYear()) ? null : $pressedAt;
        }

        // Повторная отправка из очереди с тем же client_id не создаёт второй сигнал
        $signal = SosSignal::firstOrCreate(
            ['user_id' => $request->user()->id, 'client_id' => $data['client_id']],
            $data
        );
        // Сигнал уходит сразу, а координаты телефон может найти позже
        if (! $signal->wasRecentlyCreated && $signal->latitude === null && isset($data['latitude'])) {
            $signal->update(['latitude' => $data['latitude'], 'longitude' => $data['longitude']]);
        }

        return response()->json($this->present($signal), $signal->wasRecentlyCreated ? 201 : 200);
    }

    public function show(Request $request, SosSignal $sos)
    {
        abort_unless($sos->user_id === $request->user()->id, 404);

        return response()->json($this->present($sos));
    }

    private function present(SosSignal $s): array
    {
        return ['data' => [
            'id' => $s->id,
            'status' => $s->status(),
            'created_at' => $s->created_at->toIso8601String(),
            'accepted_at' => $s->accepted_at?->toIso8601String(),
            'closed_at' => $s->closed_at?->toIso8601String(),
        ]];
    }
}
