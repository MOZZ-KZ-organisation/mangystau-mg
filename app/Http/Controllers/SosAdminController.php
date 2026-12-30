<?php

namespace App\Http\Controllers;

use App\Jobs\SendPush;
use App\Models\SosSignal;
use Illuminate\Http\Request;

class SosAdminController extends Controller
{
    public function index(Request $request)
    {
        $this->allow($request);
        // Открытые сверху: сначала непринятые
        $signals = SosSignal::with('user.subdivision')
            ->orderByRaw('closed_at IS NOT NULL, accepted_at IS NOT NULL')
            ->latest('id')->paginate(30);

        return view('admin.sos', [
            'signals' => $signals,
            // По всем страницам, а не только по открытой: по этому числу включается звук
            'newCount' => SosSignal::whereNull('accepted_at')->whereNull('closed_at')->count(),
        ]);
    }

    public function accept(Request $request, SosSignal $sos)
    {
        $this->allow($request);
        if ($sos->status() === 'new') {
            $sos->update(['accepted_at' => now(), 'accepted_by' => $request->user()->id]);
            SendPush::toUsers([$sos->user_id], ['ru' => 'Диспетчер принял сигнал', 'kz' => 'Диспетчер белгіні қабылдады'],
                ['ru' => 'Оставайтесь на связи', 'kz' => 'Байланыста болыңыз'], 'sos');
        }

        return back();
    }

    public function close(Request $request, SosSignal $sos)
    {
        $this->allow($request);
        $data = $request->validate(['resolution' => 'required|string|max:500']);
        if (! $sos->closed_at) {
            $sos->update($data + [
                'closed_at' => now(), 'closed_by' => $request->user()->id,
                'accepted_at' => $sos->accepted_at ?? now(),
                'accepted_by' => $sos->accepted_by ?? $request->user()->id,
            ]);
        }

        return back();
    }

    private function allow(Request $request): void
    {
        abort_unless($request->user()->hasPermission('browse_sos'), 403);
    }
}
