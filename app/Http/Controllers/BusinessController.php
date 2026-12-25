<?php

namespace App\Http\Controllers;

use App\Models\Business;
use Illuminate\Http\Request;

class BusinessController extends Controller
{
    /**
     * Display a listing of the resource.
     */
    public function index()
    {
          $query = Business::withLocation()->with('activityType');
     $businesses = $query->orderBy('tax_number')->paginate(20);
        return response()->json($businesses);
    }

    /**
     * Store a newly created resource in storage.
     */
    public function store(Request $request)
    {
        $data = $request->validate([
            'tax_number' => 'required|string|max:255|unique:businesses,tax_number',
            'name' => 'required|string|max:255',
            'activity_type_id' => 'required|exists:activity_types,activity_type_id',
            'is_active' => 'sometimes|required|boolean',
            'latitude' => 'required|numeric|between:-90,90',
            'longitude' => 'required|numeric|between:-180,180',
            'region_id' => 'required|exists:regions,region_id',
        ]);
        // PostGIS reads this text as a point: longitude first, then latitude
        $data['location'] = "SRID=4326;POINT({$data['longitude']} {$data['latitude']})";
        $business = Business::create($data);

        // read it again: is_active may come from the database default, and the location as two numbers
        return response()->json(Business::withLocation()->findOrFail($business->tax_number), 201);
    }

    /**
     * Display the specified resource.
     */
    public function show(string $business)
    {
        return response()->json(Business::withLocation()->with('activityType')->findOrFail($business));
    }

    /**
     * Update the specified resource in storage.
     */
    public function update(Request $request, Business $business)
    {
        $data = $request->validate([
            'name' => 'sometimes|required|string|max:255',
            'activity_type_id' => 'sometimes|required|exists:activity_types,activity_type_id',
            'is_active' => 'sometimes|required|boolean',
            // both or none: half a point is not a location
            'latitude' => 'required_with:longitude|numeric|between:-90,90',
            'longitude' => 'required_with:latitude|numeric|between:-180,180',
            'region_id' => 'sometimes|required|exists:regions,region_id',
        ]);
        if (isset($data['latitude'])) {
            $data['location'] = "SRID=4326;POINT({$data['longitude']} {$data['latitude']})";
        }
        $business->update($data);
        return response()->json(Business::withLocation()->findOrFail($business->tax_number));
    }

    /**
     * Remove the specified resource from storage.
     */
    public function destroy(Business $business)
    {
        abort_if(
            $business->visits()->withTrashed()->exists(),
            409,
            'This business still has visits'
        );
        $business->delete();
        return response()->json(null, 204);
    }
}
