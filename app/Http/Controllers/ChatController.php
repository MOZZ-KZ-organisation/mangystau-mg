<?php

namespace App\Http\Controllers;

use App\Http\Requests\SendMessageRequest;
use App\Http\Resources\NewsMessageResource;
use App\Http\Resources\SupportMessageResource;
use App\Jobs\SendPush;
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
        // Чат создаётся с первым сообщением, иначе в админке будут пустые чаты всех сотрудников
        $thread = SupportThread::where('user_id', $user->id)->first();
        $lastMsg = $thread?->messages()->latest('id')->first();
        $unreadSupportCount = $thread?->messages()
            ->whereNull('read_at')
            ->where('user_id','!=',$user->id)
            ->count() ?? 0;
        return response()->json([
            [
                'type' => 'news',
                'title' => 'Новости',
                'unread' => $unreadNewsCount,
                'last_message_preview' => $latestNews?->body,
                'last_message_date' => $this->humanTime($latestNews?->created_at)
            ],
            [
                'type' => 'support',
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
        $thread = SupportThread::where('user_id', Auth::id())->first();
        if (!$thread) {
            return SupportMessageResource::collection([]);
        }
        $thread->messages()
            ->whereNull('read_at')
            ->where('user_id','!=',Auth::id())
            ->update(['read_at'=>now()]);
        $q = $thread->messages()->with('media')->orderBy('id','desc');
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
        // Текст ответа в уведомление не кладём: он виден на заблокированном экране
        SendPush::toUsers([$thread->user_id], ['ru' => 'Поддержка', 'kz' => 'Қолдау қызметі'],
            ['ru' => 'Вам ответили в чате', 'kz' => 'Чатта сізге жауап берілді'], 'supportChat');

        return back();
    }
}