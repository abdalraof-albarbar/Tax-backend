<?php

namespace App\Http\Controllers;

use App\Models\Business;
use App\Models\Task;
use App\Models\Visit;
use Illuminate\Support\Facades\DB;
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
        $data = $request->validate($this->rules($request), [
            'employee_no.exists' => 'The selected employee is not one of your inspectors',
        ]);

        // the visit gets every task of its business's activity type, automatically
        $visit = DB::transaction(function () use ($data) {
            $visit = Visit::create($data);
            $typeId = Business::whereKey($data['tax_number'])->value('activity_type_id');
            $visit->tasks()->attach(Task::where('activity_type_id', $typeId)->pluck('task_id'));

            return $visit;
        });

        return response()->json($visit->load('tasks'), 201);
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
            'tasks',
            'report:report_id,visit_id,status',
        ]));
    }

    /**
     * Update the specified resource in storage.
     */
    public function update(Request $request, int $visit)
    {
        $visit = Visit::visibleTo($request->user())->findOrFail($visit);

        $visit->update($request->validate($this->rules($request, true), [
            'employee_no.exists' => 'The selected employee is not one of your inspectors',
        ]));

        return response()->json($visit);
    }

    /**
     * Add or remove tasks of a visit. Only tasks of the business's activity type are accepted.
     * Tasks that stay keep their done state (sync does not touch them).
     */
    public function syncTasks(Request $request, int $visit)
    {
        $visit = Visit::visibleTo($request->user())->findOrFail($visit);
        $typeId = Business::whereKey($visit->tax_number)->value('activity_type_id');

        $data = $request->validate([
            'task_ids' => 'present|array',
            'task_ids.*' => [
                'integer', 'distinct',
                Rule::exists('tasks', 'task_id')->where('activity_type_id', $typeId),
            ],
        ], [
            'task_ids.*.exists' => 'The task does not belong to the activity type of this visit\'s business',
        ]);

        $visit->tasks()->sync($data['task_ids']);

        return response()->json($visit->tasks()->get());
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
