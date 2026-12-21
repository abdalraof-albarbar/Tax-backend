<?php

namespace App\Http\Controllers;

use App\Models\User;
use App\Models\Visit;
use Illuminate\Validation\Rule;
use Illuminate\Http\Request;

class VisitController extends Controller
{
    /**
     * Display a listing of the resource.
     */
    public function index(Request $request)
    {
        $visits = Visit::visibleTo($request->user())->orderBy('visit_id')->paginate(20);

        return response()->json($visits);
    }

    /**
     * Store a newly created resource in storage.
     */
    public function store(Request $request)
    {
        $supervisorNo = $this->supervisorNo($request);
        $data = $request->validate($this->rules($supervisorNo), [
            'employee_no.exists' => 'The selected employee is not an active inspector of this supervisor',
            'tax_number.unique' => 'This business already has an open visit',
        ]);
        $data['supervisor_no'] = $supervisorNo;
        $data['status'] = empty($data['employee_no']) ? 'scheduled' : 'assigned';
        $visit = Visit::create($data);

        return response()->json($visit, 201);
    }

    /**
     * Display the specified resource.
     */
    public function show(Request $request, int $visit)
    {
        $visit = Visit::visibleTo($request->user())->findOrFail($visit);

        return response()->json($visit->load([
            'business',
            'employee',
            'supervisor',
            'report:report_id,visit_id,status',
        ]));
    }

    /**
     * Update the specified resource in storage.
     */
    public function update(Request $request, int $visit)
    {
        $visit = Visit::visibleTo($request->user())->findOrFail($visit);
        abort_unless(in_array($visit->status, ['scheduled', 'assigned'], true), 409, 'This visit can no longer be edited');

        $visit->update($request->validate($this->rules(null, $visit), [
            'tax_number.unique' => 'This business already has an open visit',
        ]));

        return response()->json($visit);
    }

    /**
     * Remove the specified resource from storage.
     */
    public function destroy(Request $request, int $visit)
    {
        $visit = Visit::visibleTo($request->user())->findOrFail($visit);

        abort_if($visit->report()->exists(), 409, 'This visit already has a report');

        $visit->delete();

        return response()->json(null, 204);
    }

    private function supervisorNo(Request $request): string
    {
        if ($request->user()->role !== 'admin') {
            $employee = $request->user()->employee;
            abort_if(! $employee, 403, 'This account has no employee record');
            $request->validate(['supervisor_no' => 'missing']);

            return $employee->employee_no;
        }

        $supervisorIds = User::where('role', 'supervisor')->where('is_active', true)->pluck('id');
        $data = $request->validate([
            'supervisor_no' => [
                'required',
                'string',
                Rule::exists('employees', 'employee_no')->whereIn('user_id', $supervisorIds),
            ],
        ]);

        return $data['supervisor_no'];
    }

    private function rules(?string $supervisorNo, ?Visit $visit = null): array
    {
        $taxNumber = Rule::unique('visits', 'tax_number')
            ->whereNull('deleted_at')
            ->whereNotIn('status', ['submitted', 'cancelled']);

        if ($visit) {
            $taxNumber->ignore($visit->visit_id, 'visit_id');
        }

        $rules = [
            'visit_date' => $visit ? 'sometimes|required|date' : 'required|date',
            'risk_level' => 'nullable|string|max:255',
            'tax_number' => [
                $visit ? 'sometimes' : 'required',
                'required',
                'string',
                'exists:businesses,tax_number',
                $taxNumber,
            ],
            // Set by the server, never sent. "missing" also rejects null
            'status' => 'missing',
        ];

        if ($visit) {
            // The inspector is chosen once: no reassigning
            $rules['employee_no'] = 'missing';
            $rules['supervisor_no'] = 'missing';
        } else {
            $inspectorIds = User::where('role', 'inspector')->where('is_active', true)->pluck('id');
            $inspectorEmployee = Rule::exists('employees', 'employee_no')
                ->whereIn('user_id', $inspectorIds)
                ->where('supervisor_no', $supervisorNo);
            $rules['employee_no'] = ['nullable', 'string', $inspectorEmployee];
        }

        return $rules;
    }
}
