<?php

namespace App\Http\Controllers;

use App\Models\Report;
use App\Models\Visit;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class ReportController extends Controller
{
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

        DB::transaction(function () use ($report) {
            // the visit stays locked until the end, so a review at the same moment waits
            $visit = Visit::lockForUpdate()->findOrFail($report->visit_id);
            abort_if(in_array($visit->status, ['review_requested', 'submitted'], true), 409, 'A report under review or approved cannot be deleted');

            $report->delete();
        });

        return response()->json(null, 204);
    }
}
