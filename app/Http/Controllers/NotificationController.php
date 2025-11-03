<?php

namespace App\Http\Controllers;

use App\Http\Resources\NotificationResource;
use App\Models\Alert;
use Illuminate\Http\Request;

class NotificationController extends Controller
{
    public function index(Request $request)
    {
        $notifications = Alert::all();
        return NotificationResource::collection($notifications);
    }

    // public function markAsRead(Request $request, $id)
    // {
    //     $notification = Notification::withoutGlobalScopes()->find($id);
    //     if (!$notification) {
    //         return response()->json(['message' => 'Notification not found'], 404);
    //     }    
    //     if ($notification->user_id !== $request->user()->id) {
    //         return response()->json(['message' => 'Forbidden'], 403);
    //     }
    //     $notification->markAsRead();
    //     return response()->json(['message' => 'MARKED']);
    // }
}
