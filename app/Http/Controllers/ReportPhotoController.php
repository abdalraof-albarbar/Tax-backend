<?php

namespace App\Http\Controllers;

use App\Models\ReportPhoto;
use Illuminate\Http\Request;

class ReportPhotoController extends Controller
{
   
    public function index()
    {
          $query = ReportPhoto::query();
     $reportPhotos = $query->orderBy('id')->paginate(20);
        return response()->json($reportPhotos);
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
    public function show(ReportPhoto $reportPhoto)
    {
        //
    }

    /**
     * Update the specified resource in storage.
     */
    public function update(Request $request, ReportPhoto $reportPhoto)
    {
        //
    }

    /**
     * Remove the specified resource from storage.
     */
    public function destroy(ReportPhoto $reportPhoto)
    {
        //
    }
}
