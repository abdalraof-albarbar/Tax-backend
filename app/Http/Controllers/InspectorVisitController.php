<?php

namespace App\Http\Controllers;

use App\Http\Controllers\Concerns\FindsInspectorEmployee;
use App\Http\Controllers\Concerns\LocksStartedVisit;
use App\Models\Report;
use App\Models\Visit;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

// Flutter: an inspector works only on their own visits and reports.
class InspectorVisitController extends Controller
{
    use FindsInspectorEmployee;
    use LocksStartedVisit;

    public function index(Request $request)
    {
        $visits = $this->employee($request)->visits()
            ->with(['business', 'report:report_id,visit_id'])
            ->orderByDesc('visit_date')
            ->orderByDesc('visit_id')
            ->paginate(20);

        return response()->json($visits);
    }

    public function show(Request $request, int $visit)
    {
        $found = $this->employee($request)->visits()
            ->withStartPoint()
            ->with(['business', 'report:report_id,visit_id'])
            ->findOrFail($visit);

        return response()->json($found);
    }

    public function start(Request $request, int $visit)
    {
        $found = $this->employee($request)->visits()->findOrFail($visit);

        $data = $request->validate([
            'latitude' => 'required|numeric|between:-90,90',
            'longitude' => 'required|numeric|between:-180,180',
        ]);

        // the server clock is UTC, but the visit day is a day in Libya
        $today = now('Africa/Tripoli')->toDateString();
        abort_if($found->visit_date > $today, 409, 'This visit cannot be started before its date');

        // the status is checked inside the UPDATE, so a cancel at the same moment is not overwritten
        $started = Visit::whereKey($found->visit_id)
            ->where('status', 'assigned')
            ->where('visit_date', '<=', $today)
            ->update([
                'status' => 'started',
                'started_at' => now(),
                // PostGIS reads this text as a point: longitude first, then latitude
                'start_location' => "SRID=4326;POINT({$data['longitude']} {$data['latitude']})",
            ]);
        abort_if($started === 0, 409, 'Only an assigned visit can be started');

        return response()->json(Visit::withStartPoint()->findOrFail($found->visit_id));
    }

    public function report(Request $request, int $visit)
    {
        $report = $this->employee($request)->visits()->findOrFail($visit)
            ->report()
            ->selectRaw('*, ST_Y(location::geometry) as latitude, ST_X(location::geometry) as longitude')
            ->with(['photos', 'documents'])
            ->first();

        abort_if($report === null, 404, 'This visit has no report yet');

        return response()->json($report->makeHidden('location'));
    }

    public function storeReport(Request $request, int $visit)
    {
        $found = $this->employee($request)->visits()->findOrFail($visit);

        $report = DB::transaction(function () use ($request, $found) {
            $this->lockStartedVisit($found->visit_id);
            abort_if($found->report()->exists(), 409, 'This visit already has a report');

            $data = $request->validate([
                'latitude' => 'required|numeric|between:-90,90',
                'longitude' => 'required|numeric|between:-180,180',
                'report_time' => 'required|date',
                'qr_code' => 'required|string|max:255|unique:reports,qr_code',
            ]);
            $data['visit_id'] = $found->visit_id;

            return Report::createWithLocation($data);
        });

        return response()->json($report, 201);
    }
}
