<?php

namespace App\Http\Controllers;

use App\Http\Controllers\Concerns\FindsInspectorEmployee;
use App\Models\Business;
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
            ->with(['business' => fn ($query) => $query->withLocation()->with('activityType'), 'report:report_id,visit_id'])
            ->orderByDesc('visit_date')
            ->orderByDesc('visit_id')
            ->paginate(20);
        $visits->through(fn ($visit) => $visit->append('start_radius_meters'));

        return response()->json($visits);
    }

    public function show(Request $request, int $visit)
    {
        $found = $this->employee($request)->visits()
            ->with(['business' => fn ($query) => $query->withLocation()->with('activityType'), 'report:report_id,visit_id'])
            ->findOrFail($visit);
        $found->append('start_radius_meters');

        return response()->json($found);
    }

    public function start(Request $request, int $visit)
    {
        $data = $request->validate([
            'latitude' => 'required|numeric|between:-90,90',
            'longitude' => 'required|numeric|between:-180,180',
        ]);
        // PostGIS reads this text as a point: longitude first, then latitude
        $point = "SRID=4326;POINT({$data['longitude']} {$data['latitude']})";

        // the server clock is UTC, but the visit day is a day in Libya
        $today = now('Africa/Tripoli')->toDateString();

        $started = DB::transaction(function () use ($request, $visit, $point, $today) {
            // the visit stays locked until the end, so a cancel or an edit at the same moment waits
            $found = $this->employee($request)->visits()->lockForUpdate()->findOrFail($visit);
            abort_if($found->status !== 'assigned', 409, 'Only an assigned visit can be started');
            abort_if($found->visit_date > $today, 409, 'This visit cannot be started before its date');

            // both columns are geography, so the distance is in meters
            $isNear = Business::whereKey($found->tax_number)
                ->whereRaw('ST_DWithin(location, ?::geography, ?)', [$point, Visit::START_RADIUS_METERS])
                ->exists();
            abort_unless($isNear, 422, 'You must be within '.Visit::START_RADIUS_METERS.' meters of the business to start the visit');

            $found->forceFill([
                'status' => 'started',
                'started_at' => now(),
                'start_location' => $point,
            ])->save();
            $found->notifyPeople('status_changed', $request->user());

            return $found;
        });

        return response()->json($started->refresh());
    }

    public function requestReview(Request $request, int $visit)
    {
        $sent = DB::transaction(function () use ($request, $visit) {
            // the visit stays locked until the end, so a cancel at the same moment waits
            $found = $this->employee($request)->visits()->lockForUpdate()->findOrFail($visit);
            abort_if($found->status !== 'started', 409, 'Only a started visit can be sent for review');
            abort_unless($found->report()->exists(), 409, 'This visit has no report yet');

            $hasMissingAnswer = $found->questions()
                ->where('is_required', true)
                ->whereNull('answer')
                ->exists();
            abort_if($hasMissingAnswer, 409, 'Answer all the required questions first');

            $found->update(['status' => 'review_requested']);
            $found->notifyPeople('status_changed', $request->user());

            return $found;
        });

        return response()->json($sent);
    }

    // The supervisor returned the report: open the visit again so the inspector can fix it
    public function resume(Request $request, int $visit)
    {
        $found = $this->employee($request)->visits()->findOrFail($visit);

        // the visit and its notification are saved together, or not at all
        DB::transaction(function () use ($request, $found) {
            $resumed = Visit::whereKey($found->visit_id)
                ->where('status', 'not_correct')
                ->update(['status' => 'started']);
            abort_if($resumed === 0, 409, 'Only a returned visit can be resumed');

            $found->refresh();
            $found->notifyPeople('status_changed', $request->user());
        });

        return response()->json($found);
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
