<?php

namespace App\Http\Controllers;

use App\Http\Controllers\Concerns\ServesReportFiles;
use App\Models\Report;
use App\Models\Visit;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;

class ReportController extends Controller
{
    use ServesReportFiles;

    /**
     * Display a listing of the resource.
     */
    public function index(Request $request)
    {
        $reports = Report::visibleTo($request->user())->orderBy('report_id')->paginate(20);
        return response()->json($reports);
    }

    /**
     * Store a newly created resource in storage.
     */
    public function store(Request $request)
    {
        $data =$request->validate([
            'report_time' => 'required|date',
            'qr_code' => 'required|string|max:255|unique:reports,qr_code',
            'visit_id' => 'required|exists:visits,visit_id|unique:reports,visit_id',
        ]);
        // a supervisor can only add a report to a visit of his own inspectors
        abort_unless(Visit::visibleTo($request->user())->whereKey($data['visit_id'])->exists(), 404, 'Visit not found');
        $report = Report::create($data);
        return response()->json($report, 201);
    }

    /**
     * Display the specified resource.
     */
    public function show(Request $request, int $report)
    {
        $report = Report::visibleTo($request->user())->findOrFail($report);
        return response()->json($report);
    }

    /**
     * Remove the specified resource from storage.
     */
    public function destroy(Request $request, int $report)
    {
        $report = Report::visibleTo($request->user())->findOrFail($report);

        $files = DB::transaction(function () use ($report) {
            // the visit stays locked until the end, so a review at the same moment waits
            $visit = Visit::lockForUpdate()->findOrFail($report->visit_id);
            abort_if(in_array($visit->status, ['review_requested', 'submitted'], true), 409, 'A report under review or approved cannot be deleted');

            // the database deletes the photo and document rows with the report,
            // so their file paths are read first, also of the soft deleted ones.
            // The locks stop an admin from adding a file, or moving one, until the end
            Report::lockForUpdate()->findOrFail($report->report_id);
            $photos = $report->photos()->withTrashed()->lockForUpdate()->pluck('photo_url');
            $documents = $report->documents()->withTrashed()->lockForUpdate()->pluck('document_url');
            $report->delete();

            return $photos->concat($documents);
        });

        Storage::disk(self::REPORT_FILES_DISK)->delete($files->all());

        return response()->json(null, 204);
    }
}
