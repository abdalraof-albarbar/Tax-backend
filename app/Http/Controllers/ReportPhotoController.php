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
        $data = $request->validate([
            'report_id' => 'required|exists:reports,id',
            'photo' => 'required|file|mimes:jpg,jpeg,png|max:5120', // بحد أقصى 5MB
        ]);
        $path =$request->file('photo')->store('report_photos', 'public');
        $reportPhoto = new ReportPhoto;
        $reportPhoto->fill($data);
        $reportPhoto->photo_path = $path;
        $reportPhoto->save();
        return response()->json($reportPhoto, 201);
    }

    /**
     * Display the specified resource.
     */
    public function show(ReportPhoto $reportPhoto)
    {
        return response()->json($reportPhoto);
    }

    /**
     * Update the specified resource in storage.
     */
    public function update(Request $request, ReportPhoto $reportPhoto)
    {
        $data = $request->validate([
            'report_id' => 'sometimes|required|exists:reports,id',
            'photo' => 'sometimes|required|file|mimes:jpg,jpeg,png|max:5120', // بحد أقصى 5MB
        ]);

        if ($request->hasFile('photo')) {
            // حذف الملف القديم إذا كان موجودًا
            if ($reportPhoto->photo_path) {
                Storage::disk('public')->delete($reportPhoto->photo_path);
            }
            $path = $request->file('photo')->store('report_photos', 'public');
            $data['photo_path'] = $path;
        }

        $reportPhoto->update($data);
        return response()->json($reportPhoto);
    }

    /**
     * Remove the specified resource from storage.
     */
    public function destroy(ReportPhoto $reportPhoto)
    {
        //
    }
}
