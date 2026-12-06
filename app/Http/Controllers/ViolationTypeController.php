<?php

namespace App\Http\Controllers;

use App\Models\ViolationType;
use Illuminate\Http\Request;

class ViolationTypeController extends Controller
{
    /**
     * Display a listing of the resource.
     */
    public function index()
    {
          $query = ViolationType::query();
     $violationTypes = $query->orderBy('violation_type_id')->paginate(20);
        return response()->json($violationTypes);
    }

    /**
     * Store a newly created resource in storage.
     */
    public function store(Request $request)
    {
        //
    }

    /**
     * Display the specified resource.
     */
    public function show(ViolationType $violationType)
    {
        //
    }

    /**
     * Update the specified resource in storage.
     */
    public function update(Request $request, ViolationType $violationType)
    {
        //
    }

    /**
     * Remove the specified resource from storage.
     */
    public function destroy(ViolationType $violationType)
    {
        //
    }
}
