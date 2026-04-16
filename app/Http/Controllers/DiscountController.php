<?php

namespace App\Http\Controllers;

use App\Http\Requests\StoreDiscountRequest;
use App\Http\Resources\DiscountResource;
use App\Models\Discount;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;

class DiscountController extends Controller
{
    public function index(Request $request)
    {
        $query = Discount::query()->active()
            ->orderByDesc('created_at');
        if ($request->filled('category')) {
            $query->where('category', $request->category);
        }
        $discounts = $query->paginate(10);
        return DiscountResource::collection($discounts);
    }
}
