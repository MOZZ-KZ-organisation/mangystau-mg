<?php

namespace App\Http\Controllers;

use App\Models\UserDevice;
use App\Support\Integrations\DemoEdo;
use App\Support\Integrations\DemoErp;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Laravel\Sanctum\PersonalAccessToken;

class IntegrationStubController extends Controller
{
    public function payslips(Request $request, DemoErp $erp)
    {
        $this->demoOnly();

        return $this->demo(array_map(fn (string $m) => $erp->payslip($request->user(), $m), $erp->months()));
    }

    public function leaveBalance(Request $request, DemoErp $erp)
    {
        $this->demoOnly();

        return $this->demo($erp->leaveBalance($request->user()));
    }

    public function documents(Request $request, DemoEdo $edo)
    {
        $this->demoOnly();
        $done = DB::table('edo_acknowledgements')->where('user_id', $request->user()->id)
            ->pluck('acknowledged_at', 'document_id');

        return $this->demo(array_map(fn (array $d) => $d + [
            'acknowledged_at' => isset($done[$d['id']]) ? \Carbon\Carbon::parse($done[$d['id']])->toIso8601String() : null,
        ], $edo->documents()));
    }

    /** Отметка об ознакомлении. Это не подпись ЭЦП */
    public function acknowledge(Request $request, string $id, DemoEdo $edo)
    {
        $this->demoOnly();
        abort_unless(in_array($id, array_column($edo->documents(), 'id'), true), 404);
        DB::table('edo_acknowledgements')->insertOrIgnore([
            'user_id' => $request->user()->id, 'document_id' => $id, 'acknowledged_at' => now(),
        ]);

        return response()->json(['message' => 'OK', 'demo' => true]);
    }

    public function savePushToken(Request $request)
    {
        $data = $request->validate(['token' => 'required|string|max:500', 'platform' => 'required|in:ios,android', 'locale' => 'nullable|in:ru,kz']);
        $access = $request->user()->currentAccessToken();
        $device = $access instanceof PersonalAccessToken ? UserDevice::ofToken($access) : null;

        // Один телефон принадлежит тому, кто вошёл в него последним
        DB::table('push_tokens')->updateOrInsert(
            ['token_hash' => hash('sha256', $data['token'])],
            ['locale' => $data['locale'] ?? 'ru', 'device_id' => $device?->id] + $data + ['user_id' => $request->user()->id, 'created_at' => now(), 'updated_at' => now()]
        );

        return response()->json(['message' => 'OK']);
    }

    public function deletePushToken(Request $request)
    {
        $data = $request->validate(['token' => 'required|string|max:500']);
        DB::table('push_tokens')->where('token_hash', hash('sha256', $data['token']))
            ->where('user_id', $request->user()->id)->delete();

        return response()->json(['message' => 'OK']);
    }

    private function demoOnly(): void
    {
        abort_unless(config('services.demo_data'), 503, 'Система заказчика ещё не подключена.');
    }

    private function demo(array $data)
    {
        return response()->json(['demo' => true, 'data' => $data]);
    }
}
