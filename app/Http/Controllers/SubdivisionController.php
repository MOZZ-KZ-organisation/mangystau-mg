<?php

namespace App\Http\Controllers;

use App\Http\Requests\SubdivisionRequest;
use App\Http\Requests\UpdateSubdivisionRequest;
use App\Http\Resources\SubdivisionResource;
use App\Models\Subdivision;
use Illuminate\Http\Request;

class SubdivisionController extends Controller
{
    public function index()
    {
        $subdivisions = Subdivision::all();
        return SubdivisionResource::collection($subdivisions);
    }

    public function store(SubdivisionRequest $request)
    {
        $subdivision = Subdivision::create($request->validated());
        return new SubdivisionResource($subdivision);
    }

    public function update(Request $request, Subdivision $subdivision)
    {
        $validated = $request->validate([
            'name' => 'required|string|max:255|unique:subdivisions,name,' . $subdivision->id,
        ]);
        $subdivision->update($validated);
        return new SubdivisionResource($subdivision);
    }

    public function destroy(Subdivision $subdivision)
    {
        $subdivision->delete();
        return response()->json(['message' => 'DELETED']);
    }
}
