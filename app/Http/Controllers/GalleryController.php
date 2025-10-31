<?php

namespace App\Http\Controllers;

use App\Http\Resources\GalleryResource;
use App\Models\News;
use Illuminate\Http\Request;

class GalleryController extends Controller
{
    public function index(Request $request)
    {
        $tag = $request->query('tag');
        $query = News::published()->orderByDesc('published_at');
        if ($tag) {
            $query->whereJsonContains('tags', $tag);
        }
        $news = $query->paginate(20);
        $gallery = $news->getCollection()->flatMap(function ($newsItem) {
            $media = json_decode($newsItem->media_url, true);
            if (is_array($media)) {
                return collect($media)->map(function ($file) use ($newsItem) {
                    return [
                        'id' => $newsItem->id,
                        'madia' => url('storage/' . ltrim($file['download_link'], '/'))
                    ];
                });
            }
            return [];
        });
        return response()->json([
            'data' => $gallery->values(),
            'current_page' => $news->currentPage(),
            'last_page' => $news->lastPage(),
        ]);
    }

    public function show($id)
    {
        $news = News::published()->findOrFail($id);
        return new GalleryResource($news);
    }
}
