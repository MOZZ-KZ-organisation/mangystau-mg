<?php

namespace App\Http\Controllers;

use App\Events\NewMessageSent;
use App\Http\Requests\SendMessageRequest;
use App\Http\Resources\ChatPreviewResource;
use App\Http\Resources\ChatResource;
use App\Http\Resources\MessageResource;
use App\Models\Chat;
use App\Models\Message;
use App\Models\User;
use Illuminate\Http\Request;

class ChatController extends Controller
{
    public function index(Request $request)
    {
        $chats = Chat::where('user_id', $request->user()->id)->get();
        return ChatPreviewResource::collection($chats);    
    }

    public function startChat(SendMessageRequest $request)
    {
        $user = $request->user();
        $admin = User::whereHas('role', function ($query) {
            $query->where('name', 'admin');
        })->firstOrFail();        
        $chat = Chat::firstOrCreate([
            'title' => "Поддержка",
            'user_id' => $user->id,
            'admin_id' => $admin->id,
        ]);
        $message = $chat->messages()->create([
            'sender_id' => $user->id,
            'message' => $request->message,
        ]);
        event(new NewMessageSent($message));
        return new ChatResource($chat);
    }

    public function sendMessage(SendMessageRequest $request, Chat $chat)
    {
        $message = $chat->messages()->create([
            'sender_id' => $request->user()->id,
            'message' => $request->message,
        ]);
        event(new NewMessageSent($message));
        return new MessageResource($message);
    }

    public function getMessages(Chat $chat)
    {
        $user = request()->user();
        $chat->messages()
            ->where('sender_id', '!=', $user->id)
            ->where('is_read', false)
            ->update(['is_read' => true]);
        return new ChatResource($chat);
    }

    public function markAsRead(Message $message)
    {
        $message->update(['is_read' => true]);
        return response()->json(['status' => 'ok']);
    }
}