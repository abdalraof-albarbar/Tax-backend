<?php

namespace App\Http\Controllers;

use App\Models\Region;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class RegionController extends Controller
{
    /**
     * Display a listing of the resource.
     */
    public function index()
    {
     $query = Region::query();
     $regions = $query->orderBy('region_id')->paginate(20);
        return response()->json($regions);
        
    }

    /**
     * Store a newly created resource in storage.
     */
    public function store(Request $request)
    {
        $data=$request->validate([
            'name' => 'required|string|max:255|unique:regions,name',
        ]);
        $region = Region::create($data);
        return response()->json($region, 201);
    }

    /**
     * Display the specified resource.
     */
    public function show(Region $region)
    {
        return response()->json($region);
    }

    /**
     * Update the specified resource in storage.
     */
    public function update(Request $request, Region $region)
    {
    $data=$request->validate([
        'name'=> ['sometimes', 'required', 'string', 'max:255', Rule::unique('regions', 'name')->ignore($region->region_id, 'region_id')],
    ]);
    $region->update($data);
    return response()->json($region);
    }

    /**
     * Remove the specified resource from storage.
     */
    public function destroy(Region $region)
    {
        abort_if(
            $region->employees()->exists() || $region->businesses()->exists(),
            409,
            'This region still has employees or businesses'
        );
        $region->delete();
        return response()->json(null, 204);
    }
}


