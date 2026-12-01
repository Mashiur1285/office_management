<?php

namespace App\Http\Controllers;

use App\Models\Airline;
use App\Queries\AirlineDirectoryQuery;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class AirlineController extends Controller
{
    public function index(Request $request, AirlineDirectoryQuery $airlines): JsonResponse
    {
        $search = $request->input('q');
        $search = is_string($search) ? $search : null;

        return response()->json($airlines->list($search));
    }

    public function store(Request $request): JsonResponse
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:255', 'unique:airlines,name'],
        ]);

        $airline = Airline::create([
            'name' => trim($data['name']),
        ]);

        return response()->json($airline->only(['id', 'name']), 201);
    }

    public function update(Request $request, Airline $airline): JsonResponse
    {
        $data = $request->validate([
            'name' => [
                'required',
                'string',
                'max:255',
                Rule::unique('airlines', 'name')->ignore($airline->id),
            ],
        ]);

        $airline->update(['name' => trim($data['name'])]);

        return response()->json($airline->refresh()->only(['id', 'name']));
    }

    public function destroy(Airline $airline): JsonResponse
    {
        $airline->delete();

        return response()->json(['ok' => true]);
    }
}
