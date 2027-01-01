<?php

namespace App\Http\Controllers;

use App\Http\Requests\UpdateProfileRequest;
use App\Http\Resources\UserResource;
use App\Models\ContactChange;
use App\Models\User;
use App\Support\AppSections;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class UserController extends Controller
{
    public function profile()
    {
        return new UserResource(Auth::user());
    }

    public function sections(Request $request)
    {
        return response()->json(['data' => ['hidden' => AppSections::hiddenFor($request->user())]]);
    }

    public function updateProfile(UpdateProfileRequest $request)
    {
        $user = Auth::user();
        if (!($user instanceof User)) {
            return response()->json(['error' => 'Unauthorized'], 401);
        }
        // Новые контакты начнут действовать после подтверждения кадрами
        ContactChange::request($user, $request->validated());
        return new UserResource($user);
    }

    // public function applications(Request $request)
    // {
    //     $user = Auth::user();
    //     $sanatoriumApplications = SanatoriumApplication::where('user_id', $user->id)->with('sanatorium')->get();
    //     $sportApplications = SportApplication::where('user_id', $user->id)->with('sport')->get();
    //     $touristSpotApplications = TouristSpotApplication::where('user_id', $user->id)->with('touristSpot')->get();
    //     return new UserApplicationsResource((object)[
    //         'sanatorium_applications' => $sanatoriumApplications,
    //         'sport_applications' => $sportApplications,
    //         'tourist_spot_applications' => $touristSpotApplications,
    //     ]);
    // }
}

