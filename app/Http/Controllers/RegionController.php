<?php

namespace App\Http\Controllers;

use App\Models\Region;
use Illuminate\Http\Request;

class RegionController extends Controller
{
    /**
     * Display a listing of the resource.
     */
    public function index()
    {
     $query = Region::query();
     $regions = $query->orderBy('id')->paginate(20);
        return response()->json($regions);
        
    }

    /**
     * Store a newly created resource in storage.
     */
    public function store(Request $request)
    {
        $data=$request->validate([
            'name' => 'required|string|max:255',
            'code' => 'required|string|max:10|unique:regions,code',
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
        'name'=> 'sometimes|required|string|max:255',
        'code'=> 'sometimes|required|string|max:10|unique:regions,code',
    ]);
    $region->update($data);
    return response()->json($region);
    }

    /**
     * Remove the specified resource from storage.
     */
    public function destroy(Region $region)
    {
        $region->delete();
        return response()->json(null, 204);
    }
}


