<?php

namespace App\Http\Controllers;

use App\Http\Resources\CouncilMemberResource;
use App\Http\Resources\CouncilPlanResource;
use App\Models\CouncilMember;
use App\Models\CouncilPlan;
use Illuminate\Http\Request;

class CouncilController extends Controller
{
    public function members()
    {
        $members = CouncilMember::orderByRaw("FIELD(type, 'main_chairman', 'field_chairman', 'member')")
            ->orderBy('name')->get();
        return CouncilMemberResource::collection($members);
    }

    public function plans(Request $request)
    {
        $plans = CouncilPlan::orderByDesc('date')->paginate(10);
        return CouncilPlanResource::collection($plans);
    }
}
