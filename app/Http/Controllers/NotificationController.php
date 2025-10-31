<?php

namespace App\Http\Controllers;

use App\Http\Requests\StoreNotificationRequest;
use App\Http\Resources\NotificationResource;
use App\Models\Notification;
use Illuminate\Http\Request;

class NotificationController extends Controller
{
    public function index(Request $request)
    {
        $generalNotifications = Notification::where('type', 'general')->get();
        return NotificationResource::collection($generalNotifications);
    }

    public function appealResponses(Request $request)
    {
        $notifications = Notification::withoutGlobalScope('generalOnly')->unread()
            ->where('user_id', $request->user()->id)
            ->where('type', 'appeal_response')->get();
        return NotificationResource::collection($notifications);
    }

    public function markAsRead(Request $request, $id)
    {
        $notification = Notification::withoutGlobalScopes()->find($id);
        if (!$notification) {
            return response()->json(['message' => 'Notification not found'], 404);
        }    
        if ($notification->user_id !== $request->user()->id) {
            return response()->json(['message' => 'Forbidden'], 403);
        }
        $notification->markAsRead();
        return response()->json(['message' => 'MARKED']);
    }

    public function store(StoreNotificationRequest $request)
    {
        $notification = Notification::create([
            'type' => 'general',
            'data' => [
                'title' => $request->title,
                'text' => $request->text,
            ]
        ]);    
        return new NotificationResource($notification);
    }
}
