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
          $query = Business::with('activityType');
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
            'status' => 'required|string|max:255',
            'region_id' => 'required|exists:regions,region_id',
        ]);
        $business = Business::create($data);
        return response()->json($business, 201);
    }

    /**
     * Display the specified resource.
     */
    public function show(Business $business)
    {
        return response()->json($business->load('activityType'));
    }

    /**
     * Update the specified resource in storage.
     */
    public function update(Request $request, Business $business)
    {
        $data = $request->validate([
            'name' => 'sometimes|required|string|max:255',
            'activity_type_id' => 'sometimes|required|exists:activity_types,activity_type_id',
            'status' => 'sometimes|required|string|max:255',
            'region_id' => 'sometimes|required|exists:regions,region_id',
        ]);
        $business->update($data);
        return response()->json($business);
    }

    /**
     * Remove the specified resource from storage.
     */
    public function destroy(Business $business)
    {
        abort_if(
            $business->visits()->exists() || $business->taxDeclarations()->exists(),
            409,
            'This business still has visits or tax declarations'
        );
        $business->delete();
        return response()->json(null, 204);
    }
}
