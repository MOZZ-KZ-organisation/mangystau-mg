<?php

namespace App\Http\Controllers;

use App\Models\AuditLog;
use Illuminate\Http\Request;

class AuditLogController extends Controller
{
    public function index(Request $request)
    {
        abort_unless($request->user()->hasPermission('browse_audit'), 403);

        $logs = AuditLog::with('user')
            ->when($request->query('action'), fn ($q, $v) => $q->where('action', $v))
            ->when($request->query('user_id'), fn ($q, $v) => $q->where('user_id', $v))
            ->latest('id')
            ->paginate(50)
            ->withQueryString();

        return view('admin.audit', ['logs' => $logs]);
    }
}
