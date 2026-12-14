<?php

namespace App\Http\Controllers;

use App\Http\Controllers\Concerns\FindsInspectorEmployee;
use App\Models\Report;
use Illuminate\Http\Request;

// Flutter: an inspector works only on their own visits and reports.
class InspectorVisitController extends Controller
{
    use FindsInspectorEmployee;

    public function index(Request $request)
    {
        $visits = $this->employee($request)->visits()
            ->with(['business', 'report:report_id,visit_id,status'])
            ->orderByDesc('visit_date')
            ->orderByDesc('visit_id')
            ->paginate(20);

        return response()->json($visits);
    }

    public function show(Request $request, int $visit)
    {
        $found = $this->employee($request)->visits()
            ->with(['business', 'tasks', 'report:report_id,visit_id,status'])
            ->findOrFail($visit);

        return response()->json($found);
    }

    public function report(Request $request, int $visit)
    {
        $report = $this->employee($request)->visits()->findOrFail($visit)
            ->report()
            ->selectRaw('*, ST_Y(location::geometry) as latitude, ST_X(location::geometry) as longitude')
            ->with(['photos', 'documents', 'violationTypes'])
            ->first();

        abort_if($report === null, 404, 'This visit has no report yet');

        return response()->json($report->makeHidden('location'));
    }

    public function storeReport(Request $request, int $visit)
    {
        $found = $this->employee($request)->visits()->findOrFail($visit);

        abort_if($found->report()->exists(), 409, 'This visit already has a report');

        $data = $request->validate([
            'latitude' => 'required|numeric|between:-90,90',
            'longitude' => 'required|numeric|between:-180,180',
            'report_time' => 'required|date',
            'qr_code' => 'required|string|max:255|unique:reports,qr_code',
        ]);
        $data['visit_id'] = $found->visit_id;
        $data['status'] = 'بانتظار المراجعة';

        return response()->json(Report::createWithLocation($data), 201);
    }

    public function updateStatus(Request $request, int $visit)
    {
        $found = $this->employee($request)->visits()->findOrFail($visit);
        $data = $request->validate([
            'status' => 'required|in:مجدولة,مكتملة',
        ]);
        $found->update(['status' => $data['status']]);

        return response()->json($found);
    }
}
