<?php

namespace App\Http\Controllers;

use App\Models\Report;
use App\Models\Visit;
use Illuminate\Http\Request;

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
            'latitude' => 'required|numeric|between:-90,90',
            'longitude' => 'required|numeric|between:-180,180',
            'report_time' => 'required|date',
            'qr_code' => 'required|string|max:255|unique:reports,qr_code',
            'status' => 'required|string|max:255',
            'visit_id' => 'required|exists:visits,visit_id|unique:reports,visit_id',
        ]);
        // a supervisor can only add a report to a visit of his own inspectors
        abort_unless(Visit::visibleTo($request->user())->whereKey($data['visit_id'])->exists(), 404, 'Visit not found');
        $report = Report::createWithLocation($data);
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
     * Update the specified resource in storage.
     */
    public function update(Request $request, int $report)
    {
        $report = Report::visibleTo($request->user())->findOrFail($report);
        $data =$request->validate([
            'status' => 'sometimes|required|string|max:255',
        ]);
        $report->update($data);
        return response()->json($report);
    }

    /**
     * Remove the specified resource from storage.
     */
    public function destroy(Request $request, int $report)
    {
        $report = Report::visibleTo($request->user())->findOrFail($report);
        $report->delete();
        return response()->json(null, 204);
    }
}
