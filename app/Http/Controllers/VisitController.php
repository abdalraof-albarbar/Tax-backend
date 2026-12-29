<?php

namespace App\Http\Controllers;

use App\Models\User;
use App\Models\Visit;
use Closure;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Exists;
use Illuminate\Validation\ValidationException;

class VisitController extends Controller
{
    private const OPEN_VISIT_MESSAGE = 'This business already has an open visit';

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
            'tax_number.exists' => 'The selected business does not exist or is closed',
            'tax_number.unique' => self::OPEN_VISIT_MESSAGE,
        ]);
        $data['supervisor_no'] = $supervisorNo;
        // isset is false for a missing or null inspector; empty() would also reject the number "0"
        $data['status'] = isset($data['employee_no']) ? 'assigned' : 'scheduled';

        // all or nothing: a visit is never saved without its questions and notifications
        $visit = $this->saveVisit(fn () => DB::transaction(function () use ($request, $data) {
            $visit = Visit::create($data);
            $visit->copyTemplateQuestions();
            $visit->notifyPeople('status_changed', $request->user());

            return $visit;
        }));

        return response()->json($visit, 201);
    }

    /**
     * Display the specified resource.
     */
    public function show(Request $request, int $visit)
    {
        $visit = Visit::visibleTo($request->user())->withStartPoint()->findOrFail($visit);

        return response()->json($visit->load([
            'business',
            'employee',
            'supervisor',
            'report:report_id,visit_id',
        ]));
    }

    /**
     * Update the specified resource in storage.
     */
    public function update(Request $request, int $visit)
    {
        $visit = Visit::visibleTo($request->user())->findOrFail($visit);
        $data = $request->validate($this->rules(null, $visit), [
            'tax_number.exists' => 'The selected business does not exist or is closed',
            'tax_number.unique' => self::OPEN_VISIT_MESSAGE,
        ]);

        $edited = $this->saveVisit(fn () => DB::transaction(function () use ($request, $visit, $data) {
            // the visit stays locked until the end, so a start at the same moment waits
            $locked = Visit::lockForUpdate()->findOrFail($visit->visit_id);
            $isBeforeStart = in_array($locked->status, ['scheduled', 'assigned']);
            abort_unless($isBeforeStart, 409, 'This visit can no longer be edited');

            $locked->update($data);

            if ($locked->wasChanged('tax_number')) {
                $locked->replaceTemplateQuestions();
                // in "assigned" the inspector may have already seen the old business
                $locked->notifyPeople('business_changed', $request->user());
            }

            return $locked;
        }));

        return response()->json($edited->refresh());
    }

    /**
     * Remove the specified resource from storage.
     */
    public function destroy(Request $request, int $visit)
    {
        $visit = Visit::visibleTo($request->user())->findOrFail($visit);

        // the status is checked inside the same query, so a review at the same moment is not lost
        $deleted = Visit::whereKey($visit->visit_id)
            ->whereNotIn('status', ['review_requested', 'submitted'])
            ->delete();
        abort_if($deleted === 0, 409, 'A visit under review or approved cannot be deleted');

        return response()->json(null, 204);
    }

    /**
     * Give a scheduled visit its inspector. The inspector is chosen once: no reassigning.
     */
    public function assign(Request $request, int $visit)
    {
        $visit = Visit::visibleTo($request->user())->findOrFail($visit);
        $data = $request->validate([
            'employee_no' => ['required', 'string', $this->activeInspectorOf($visit->supervisor_no)],
        ], [
            'employee_no.exists' => 'The selected employee is not an active inspector of this supervisor',
        ]);

        // the status is checked inside the UPDATE, so two assigns at the same moment cannot both win
        // the visit and its notifications are saved together, or not at all
        DB::transaction(function () use ($request, $visit, $data) {
            $assigned = Visit::whereKey($visit->visit_id)
                ->where('status', 'scheduled')
                ->update(['employee_no' => $data['employee_no'], 'status' => 'assigned']);
            abort_if($assigned === 0, 409, 'Only a scheduled visit can be assigned');

            $visit->refresh();
            $visit->notifyPeople('status_changed', $request->user());
        });

        return response()->json($visit);
    }

    /**
     * Cancel a visit that has not been sent for review yet. The visit stays in the list.
     */
    public function cancel(Request $request, int $visit)
    {
        $visit = Visit::visibleTo($request->user())->findOrFail($visit);

        // the status is checked inside the UPDATE, so a change made at the same moment is not overwritten
        // the visit and its notifications are saved together, or not at all
        DB::transaction(function () use ($request, $visit) {
            $cancelled = Visit::whereKey($visit->visit_id)
                ->whereIn('status', ['scheduled', 'assigned', 'started'])
                ->update(['status' => 'cancelled']);
            abort_if($cancelled === 0, 409, 'This visit can no longer be cancelled');

            $visit->refresh();
            $visit->notifyPeople('status_changed', $request->user());
        });

        return response()->json($visit);
    }

    /**
     * Accept the report. This is the end of the visit.
     */
    public function approve(Request $request, int $visit)
    {
        $visit = Visit::visibleTo($request->user())->findOrFail($visit);

        // the visit and its notifications are saved together, or not at all
        DB::transaction(function () use ($request, $visit) {
            $approved = Visit::whereKey($visit->visit_id)
                ->where('status', 'review_requested')
                ->update(['status' => 'submitted']);
            abort_if($approved === 0, 409, 'Only a visit waiting for review can be approved');

            $visit->refresh();
            $visit->notifyPeople('status_changed', $request->user());
        });

        return response()->json($visit);
    }

    /**
     * Return the report to the inspector with the reason.
     */
    public function reject(Request $request, int $visit)
    {
        $visit = Visit::visibleTo($request->user())->findOrFail($visit);
        $data = $request->validate(['reason' => 'required|string|max:1000']);

        // the visit and its notifications are saved together, or not at all
        DB::transaction(function () use ($request, $visit, $data) {
            $rejected = Visit::whereKey($visit->visit_id)
                ->where('status', 'review_requested')
                ->update(['status' => 'not_correct', 'rejection_reason' => $data['reason']]);
            abort_if($rejected === 0, 409, 'Only a visit waiting for review can be rejected');

            $visit->refresh();
            $visit->notifyPeople('status_changed', $request->user());
        });

        return response()->json($visit);
    }

    /**
     * Two requests for the same business can both pass validation at the same moment.
     * The database index saves only one, so the other gets the validator's 422, not a 500.
     */
    private function saveVisit(Closure $save): mixed
    {
        try {
            return $save();
        } catch (UniqueConstraintViolationException $e) {
            // any other unique index is a real error: do not hide it
            if ($e->index !== 'visits_one_open_per_business') {
                throw $e;
            }

            throw ValidationException::withMessages(['tax_number' => self::OPEN_VISIT_MESSAGE]);
        }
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

    // The employee must be an inspector with an active account, under this supervisor
    private function activeInspectorOf(string $supervisorNo): Exists
    {
        $inspectorIds = User::where('role', 'inspector')->where('is_active', true)->pluck('id');

        return Rule::exists('employees', 'employee_no')
            ->whereIn('user_id', $inspectorIds)
            ->where('supervisor_no', $supervisorNo);
    }

    // A closed business gets no new visit. A visit it already has can still be edited
    private function openBusiness(?Visit $visit): Exists
    {
        return Rule::exists('businesses', 'tax_number')->where(function ($query) use ($visit) {
            $query->where('is_active', true);

            if ($visit) {
                $query->orWhere('tax_number', $visit->tax_number);
            }
        });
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
            'notes' => 'nullable|string|max:255',
            'tax_number' => [
                $visit ? 'sometimes' : 'required',
                'required',
                'string',
                $this->openBusiness($visit),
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
            $rules['employee_no'] = ['nullable', 'string', $this->activeInspectorOf($supervisorNo)];
        }

        return $rules;
    }
}
