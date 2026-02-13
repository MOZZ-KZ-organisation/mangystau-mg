<?php

namespace App\Http\Controllers;

use App\Models\Announcement;
use App\Http\Resources\AnnouncementResource;
use Illuminate\Http\Request;

class AnnouncementController extends Controller
{
    public function index()
    {
        $items = Announcement::orderByDesc('created_at')->get();
        return AnnouncementResource::collection($items);
    }

    public function show(Announcement $announcement)
    {
        return new AnnouncementResource($announcement);
    }
}