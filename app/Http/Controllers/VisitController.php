<?php

namespace App\Http\Controllers;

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
        $visits = $this->visibleVisits($request)->orderBy('visit_id')->paginate(20);

        return response()->json($visits);
    }

    /**
     * Store a newly created resource in storage.
     */
    public function store(Request $request)
    {
        $visit = Visit::create($request->validate($this->rules($request), [
            'employee_no.exists' => 'The selected employee is not one of your inspectors',
        ]));

        return response()->json($visit, 201);
    }

    /**
     * Display the specified resource.
     */
    public function show(Request $request, int $visit)
    {
        $visit = $this->visibleVisits($request)->findOrFail($visit);

        return response()->json($visit->load([
            'business',
            'employee',
            'report:report_id,visit_id,status',
        ]));
    }

    /**
     * Update the specified resource in storage.
     */
    public function update(Request $request, int $visit)
    {
        $visit = $this->visibleVisits($request)->findOrFail($visit);

        $visit->update($request->validate($this->rules($request, true), [
            'employee_no.exists' => 'The selected employee is not one of your inspectors',
        ]));

        return response()->json($visit);
    }

    /**
     * Remove the specified resource from storage.
     */
    public function destroy(Request $request, int $visit)
    {
        $visit = $this->visibleVisits($request)->findOrFail($visit);

        abort_if($visit->report()->exists(), 409, 'This visit already has a report');

        $visit->delete();

        return response()->json(null, 204);
    }

    /**
     * Admin sees every visit. A supervisor sees only the visits of the
     * inspectors who report to him (employees.supervisor_no = his employee_no).
     * Another supervisor's visit is simply not found (404).
     */
    private function visibleVisits(Request $request)
    {
        $user = $request->user();

        if ($user->role === 'admin') {
            return Visit::query();
        }

        $employee = $user->employee;
        abort_if(! $employee, 403, 'This account has no employee record');

        return Visit::query()->whereIn('employee_no', $employee->subordinates()->select('employee_no'));
    }

    private function rules(Request $request, bool $partial = false): array
    {
        $required = $partial ? 'sometimes|required|' : 'required|';
        $user = $request->user();
        $supervisorNo = null;

        if ($user->role !== 'admin') {
            $employee = $user->employee;
            abort_if(! $employee, 403, 'This account has no employee record');
            $supervisorNo = $employee->employee_no;
        }

        // The employee must be an inspector; a supervisor can only pick his own inspectors
        $inspectorEmployee = Rule::exists('employees', 'employee_no')
            ->where(function ($query) use ($supervisorNo) {
                $query->whereIn('user_id', function ($users) {
                    $users->select('id')->from('users')->where('role', 'inspector');
                });

                if ($supervisorNo !== null) {
                    $query->where('supervisor_no', $supervisorNo);
                }
            });

        return [
            'visit_date' => $required.'date',
            'status' => $required.'string|max:255',
            'risk_level' => 'nullable|string|max:255',
            'tax_number' => $required.'exists:businesses,tax_number',
            'employee_no' => $partial
                ? ['sometimes', 'required', $inspectorEmployee]
                : ['required', $inspectorEmployee],
        ];
    }
}
