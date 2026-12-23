<?php

namespace App\Http\Controllers;

use App\Http\Controllers\Concerns\ServesReportFiles;
use App\Models\ReportPhoto;
use App\Models\Report;
use App\Models\Visit;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;

class ReportPhotoController extends Controller
{
    use ServesReportFiles;
   
    public function index(Request $request)
    {
        $reportPhotos = ReportPhoto::visibleTo($request->user())
            ->withTrashed($request->user()->role === 'admin') // only the admin sees deleted photos
            ->orderBy('photo_id')
            ->paginate(20);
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
        $path = $request->file('photo')->store('report_photos', self::REPORT_FILES_DISK);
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
        $reportPhoto = ReportPhoto::visibleTo($request->user())
            ->withTrashed($request->user()->role === 'admin')
            ->findOrFail($reportPhoto);
        return response()->json($reportPhoto);
    }

    /**
     * GET /report-photos/{id}/file: the image itself.
     * Same visibleTo as show(), so another supervisor's photo is 404.
     */
    public function file(Request $request, int $reportPhoto)
    {
        $reportPhoto = ReportPhoto::visibleTo($request->user())
            ->withTrashed($request->user()->role === 'admin')
            ->findOrFail($reportPhoto);
        return $this->reportFileResponse($reportPhoto->photo_url);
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
                Storage::disk(self::REPORT_FILES_DISK)->delete($reportPhoto->photo_url);
            }
            $data['photo_url'] = $request->file('photo')->store('report_photos', self::REPORT_FILES_DISK);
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

        DB::transaction(function () use ($reportPhoto) {
            // the visit stays locked until the end, so an approve at the same moment waits
            $visit = Visit::lockForUpdate()->findOrFail($reportPhoto->report->visit_id);
            abort_if($visit->status === 'submitted', 409, 'An approved report keeps its photos and documents');

            // soft delete: the row gets deleted_at, and the file stays.
            // report_id is checked again: an admin may have moved it to another report
            $deleted = ReportPhoto::whereKey($reportPhoto->photo_id)
                ->where('report_id', $reportPhoto->report_id)
                ->delete();
            abort_if($deleted === 0, 404, 'Photo not found');
        });

        return response()->json(null, 204);
    }
}
