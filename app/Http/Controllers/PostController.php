<?php

namespace App\Http\Controllers;

use App\Http\Resources\PostListResource;
use App\Http\Resources\PostResource;
use App\Models\Post;
use Illuminate\Http\Request;

class PostController extends Controller
{
    public function index(Request $request)
    {
        $lang = $request->get('lang', 'ru');
        $posts = Post::where('language', $lang)
            ->orderByDesc('published_at')
            ->paginate(10);
        return PostListResource::collection($posts);
    }

    public function show($id)
    {
        $post = Post::findOrFail($id);
        return new PostResource($post);
    }
}
