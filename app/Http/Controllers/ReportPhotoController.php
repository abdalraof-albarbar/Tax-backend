<?php

namespace App\Http\Controllers;

use App\Models\ReportPhoto;
use App\Models\Report;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;

class ReportPhotoController extends Controller
{
   
    public function index(Request $request)
    {
        $reportPhotos = ReportPhoto::visibleTo($request->user())->orderBy('photo_id')->paginate(20);
        return response()->json($reportPhotos);
    }

    /**
     * Store a newly created resource in storage.
     */
    public function store(Request $request)
    {
        $data = $request->validate([
            'report_id' => 'required|exists:reports,report_id',
            'photo' => 'required|file|mimes:jpg,jpeg,png|max:5120', // بحد أقصى 5MB
        ]);
        abort_unless(Report::visibleTo($request->user())->whereKey($data['report_id'])->exists(), 404, 'Report not found');
        $path = $request->file('photo')->store('report_photos', 'public');
        $reportPhoto = ReportPhoto::create([
            'report_id' => $data['report_id'],
            'photo_url' => $path,
        ]);
        return response()->json($reportPhoto, 201);
    }

    /**
     * Display the specified resource.
     */
    public function show(Request $request, int $reportPhoto)
    {
        $reportPhoto = ReportPhoto::visibleTo($request->user())->findOrFail($reportPhoto);
        return response()->json($reportPhoto);
    }

    /**
     * Update the specified resource in storage.
     */
    public function update(Request $request, int $reportPhoto)
    {
        $reportPhoto = ReportPhoto::visibleTo($request->user())->findOrFail($reportPhoto);
        $data = $request->validate([
            'report_id' => 'sometimes|required|exists:reports,report_id',
            'photo' => 'sometimes|required|file|mimes:jpg,jpeg,png|max:5120', // بحد أقصى 5MB
        ]);

        if (isset($data['report_id'])) {
            abort_unless(Report::visibleTo($request->user())->whereKey($data['report_id'])->exists(), 404, 'Report not found');
        }

        if ($request->hasFile('photo')) {
            // حذف الملف القديم إذا كان موجودًا
            if ($reportPhoto->photo_url) {
                Storage::disk('public')->delete($reportPhoto->photo_url);
            }
            $data['photo_url'] = $request->file('photo')->store('report_photos', 'public');
        }
        unset($data['photo']);

        $reportPhoto->update($data);
        return response()->json($reportPhoto);
    }

    /**
     * Remove the specified resource from storage.
     */
    public function destroy(Request $request, int $reportPhoto)
    {
        $reportPhoto = ReportPhoto::visibleTo($request->user())->findOrFail($reportPhoto);
        Storage::disk('public')->delete($reportPhoto->photo_url);
        $reportPhoto->delete();
        return response()->json(null, 204);
    }
}
