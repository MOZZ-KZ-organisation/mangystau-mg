<?php

namespace App\Http\Controllers;

use App\Http\Requests\NewsRequest;
use App\Http\Resources\NewsResource;
use App\Models\News;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class NewsController extends Controller
{
    public function index()
    {
        $news = News::all();
        return NewsResource::collection($news);
    }

    public function getNews(Request $request)
    {
        $lang = $request->get('lang', 'ru');
        $query = News::published();
        if ($request->filled('search')) {
            $search = $request->search;

            $query->where(function ($q) use ($search, $lang) {
                $q->where("title_$lang", 'like', "%{$search}%")
                ->orWhere("description_$lang", 'like', "%{$search}%");
            });
        }
        if ($request->filled('tags')) {
            $tags = array_map('trim', explode(',', $request->tags));

            $query->where(function ($q) use ($tags) {
                foreach ($tags as $tag) {
                    $q->orWhereRaw("JSON_CONTAINS(tags, ?)", [json_encode($tag)]);
                }
            });
        }
        $news = $query->latest()->get();
        return NewsResource::collection($news);
    }

    public function show($id)
    {
        $news = News::find($id);
        if (is_null($news)) {
            return response()->json(['message' => 'NOT_FOUND'], 404);
        }
		$news->incrementViews();
        return new NewsResource($news);
    }

    public function store(NewsRequest $request)
    {
        News::create($request->validated());
        return response()->json(['message' => 'CREATED'], 201);
    }

    public function update(NewsRequest $request, $id)
    {
        $news = News::find($id);
        if (is_null($news)) {
            return response()->json(['message' => 'NOT_FOUND'], 404);
        }
        $news->update($request->validated());
        return response()->json(['message' => 'UPDATED'], 201);
    }

    public function destroy($id)
    {
        $news = News::find($id);
        if (is_null($news)) {
            return response()->json(['message' => 'NOT_FOUND'], 404);
        }
        $news->delete();
        return response()->json(null, 204);
    }

    public function toggleLike($id, Request $request)
    {
        $user = $request->user();
        $news = News::findOrFail($id);
        $exists = $news->likes()->where('user_id', $user->id)->exists();
        if ($exists) {
            $news->likes()->detach($user->id);
            $news->decrement('likes_count');
            $liked = false;
        } else {
            $news->likes()->attach($user->id);
            $news->increment('likes_count');
            $liked = true;
        }
        return response()->json([
            'liked' => $liked,
            'likes_count' => $news->likes_count,
        ]);
    }
    
    public function getTags()
    {
        $tags = DB::table('news')->pluck('tags')
            ->map(fn($tags) => json_decode($tags, true) ?? []) 
            ->flatten() ->unique() ->values(); 
        return response()->json(['data' => $tags]);
    }
}
