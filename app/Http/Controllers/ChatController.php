<?php

namespace App\Http\Controllers;

use App\Http\Requests\SendMessageRequest;
use App\Http\Resources\NewsMessageResource;
use App\Http\Resources\SupportMessageResource;
use App\Models\NewsPost;
use App\Models\NewsRead;
use App\Models\SupportMessage;
use App\Models\SupportThread;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class ChatController extends Controller
{
    public function index()
    {
        $user = Auth::user();
        $latestNews = NewsPost::latest()->first();
        $unreadNewsCount = NewsPost::whereDoesntHave('reads', function($q) use ($user){
            $q->where('user_id',$user->id);
        })->count();
        $thread = SupportThread::firstOrCreate(['user_id'=>$user->id]);
        $lastMsg = $thread->messages()->latest()->first();
        $unreadSupportCount = $thread->messages()
            ->whereNull('read_at')
            ->where('user_id','!=',$user->id)
            ->count();
        return response()->json([
            [
                'title' => 'Новости',
                'unread' => $unreadNewsCount,
                'last_message_preview' => $latestNews?->body,
                'last_message_date' => $this->humanTime($latestNews?->created_at)
            ],
            [
                'title' => 'Поддержка',
                'unread' => $unreadSupportCount,
                'last_message_preview' => $lastMsg?->body,
                'last_message_date' => $this->humanTime($lastMsg?->created_at)
            ]
        ]);
    }

    private function humanTime($time)
    {
        if(!$time) return null;
        $diff = (int) $time->diffInMinutes(now());
        if ($diff < 1) return 'Только что';
        if ($diff < 60) return $diff.' мин назад';
        if ($diff < 120) return '1 час назад';
        if ($time->isToday()) return $time->format('Сегодня в H:i');
        if ($time->isYesterday()) return 'Вчера';
        return $time->format('d.m.y');
    }

    protected function getThread(): SupportThread
    {
        return SupportThread::firstOrCreate([
            'user_id' => auth()->id()
        ]);
    }

    public function support(Request $r)
    {
        $thread = $this->getThread();
        $thread->messages()
            ->whereNull('read_at')
            ->where('user_id','!=',Auth::id())
            ->update(['read_at'=>now()]);
        $q = $thread->messages()->orderBy('id','desc');
        if ($r->before_id) {
            $q->where('id','<',$r->before_id);
        }
        return SupportMessageResource::collection(
            $q->limit(30)->get()->sortBy('id')->values()
        );
    }

    public function news(Request $r)
    {
        $user = Auth::user();
        $unreadIds = NewsPost::whereDoesntHave('reads', function($q) use ($user){
                $q->where('user_id',$user->id);
            })
            ->pluck('id');
        foreach ($unreadIds as $id) {
            NewsRead::firstOrCreate([
                'news_post_id' => $id,
                'user_id' => $user->id,
            ]);
        }
        $q = NewsPost::orderBy('id','desc');
        if ($r->before_id) {
            $q->where('id','<',$r->before_id);
        }
        $items = $q->limit(30)->get()->sortBy('id')->values();
        return NewsMessageResource::collection($items);
    }

    public function storeSupport(SendMessageRequest $r)
    {
        $thread = $this->getThread();
        $msg = $thread->messages()->create([
            'user_id' => auth()->id(),
            'body' => $r->filled('body')
                ? trim($r->body) : null,
        ]);
        if ($r->hasFile('media')) {
            foreach ($r->file('media') as $file) {
                $type = str_starts_with($file->getMimeType(), 'video')
                    ? 'video' : 'image';
                $path = $file->store('support_media', 'public');
                $msg->media()->create([
                    'type' => $type,
                    'path' => $path,
                    'mime' => $file->getMimeType(),
                ]);
            }
        }
        return new SupportMessageResource($msg->load('media'));
    }

    public function send(SendMessageRequest $request, SupportThread $thread)
    {
        abort_unless($request->user()->hasPermission('read_support_threads'), 403);

        SupportMessage::create([
            'thread_id' => $thread->id,
            'user_id' => auth()->id(), 
            'body' => $request->body
        ]);
        return back();
    }
}