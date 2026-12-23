<?php

namespace App\Http\Controllers;

use App\Http\Controllers\Concerns\FindsInspectorEmployee;
use App\Models\Report;
use App\Models\Visit;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

// Flutter: an inspector works only on their own visits and reports.
class InspectorVisitController extends Controller
{
    use FindsInspectorEmployee;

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

        return response()->json($found->refresh());
    }

    public function requestReview(Request $request, int $visit)
    {
        $sent = DB::transaction(function () use ($request, $visit) {
            // the visit stays locked until the end, so a cancel at the same moment waits
            $found = $this->employee($request)->visits()->lockForUpdate()->findOrFail($visit);
            abort_if($found->status !== 'started', 409, 'Only a started visit can be sent for review');
            abort_unless($found->report()->exists(), 409, 'This visit has no report yet');

            $found->update(['status' => 'review_requested']);

            return $found;
        });

        return response()->json($sent);
    }

    // The supervisor returned the report: open the visit again so the inspector can fix it
    public function resume(Request $request, int $visit)
    {
        $found = $this->employee($request)->visits()->findOrFail($visit);

        $resumed = Visit::whereKey($found->visit_id)
            ->where('status', 'not_correct')
            ->update(['status' => 'started']);
        abort_if($resumed === 0, 409, 'Only a returned visit can be resumed');

        return response()->json($found->refresh());
    }

    public function report(Request $request, int $visit)
    {
        $report = $this->employee($request)->visits()->findOrFail($visit)
            ->report()
            ->with(['photos', 'documents'])
            ->first();

        abort_if($report === null, 404, 'This visit has no report yet');

        return response()->json($report);
    }

    public function storeReport(Request $request, int $visit)
    {
        $report = DB::transaction(function () use ($request, $visit) {
            // the visit stays locked until the end, so a cancel at the same moment waits
            $found = $this->employee($request)->visits()->lockForUpdate()->findOrFail($visit);
            abort_if($found->status !== 'started', 409, 'This visit is not started');
            abort_if($found->report()->exists(), 409, 'This visit already has a report');

            $data = $request->validate([
                'report_time' => 'required|date',
                'qr_code' => 'required|string|max:255|unique:reports,qr_code',
            ]);
            $data['visit_id'] = $found->visit_id;

            return Report::create($data);
        });

        return response()->json($report, 201);
    }
}
