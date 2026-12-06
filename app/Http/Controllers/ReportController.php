<?php

namespace App\Http\Controllers;

use App\Models\Report;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class ReportController extends Controller
{
    /**
     * Display a listing of the resource.
     */
    public function index()
    {
          $query = Report::query();
     $reports = $query->orderBy('report_id')->paginate(20);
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
        // geography point (PostGIS): longitude first, then latitude.
        // The numbers go in as ? bindings, never inside the SQL text.
        $row = DB::selectOne(
            'insert into reports (location, report_time, qr_code, status, visit_id, created_at, updated_at)
             values (ST_SetSRID(ST_MakePoint(?, ?), 4326)::geography, ?, ?, ?, ?, now(), now())
             returning report_id',
            [$data['longitude'], $data['latitude'], $data['report_time'], $data['qr_code'], $data['status'], $data['visit_id']]
        );
        // return latitude/longitude as numbers instead of the binary location
        $report = Report::selectRaw('*, ST_Y(location::geometry) as latitude, ST_X(location::geometry) as longitude')
            ->findOrFail($row->report_id)
            ->makeHidden('location');
        return response()->json($report, 201);
    }

    /**
     * Display the specified resource.
     */
    public function show(Report $report)
    {
        return response()->json($report);
    }

    /**
     * Update the specified resource in storage.
     */
    public function update(Request $request, Report $report)
    {
        $data =$request->validate([
            'status' => 'sometimes|required|string|max:255',
        ]);
        $report->update($data);
        return response()->json($report);
    }

    /**
     * Remove the specified resource from storage.
     */
    public function destroy(Report $report)
    {
        $report->delete();
        return response()->json(null, 204);
    }
}
