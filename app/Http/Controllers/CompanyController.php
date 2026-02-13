<?php

namespace App\Http\Controllers;

use App\Http\Resources\CompanyPersonResource;
use App\Models\CompanyPage;
use App\Models\CompanyPerson;
use Illuminate\Http\Request;

class CompanyController extends Controller
{
    public function about(Request $request)
    {
        $lang = $request->header('Accept-Language') === 'kz' ? 'kz' : 'ru';
        $page = CompanyPage::first();
        $items = CompanyPerson::get()->groupBy('category');
        return response()->json([
            'about' => $page ? [
                'content' => $page->{'content_'.$lang},
            ] : null,
            'management' => CompanyPersonResource::collection(
                $items->get('management', collect())
            ),
            'department_heads' => CompanyPersonResource::collection(
                $items->get('department_heads', collect())
            ),
        ]);
    }
}