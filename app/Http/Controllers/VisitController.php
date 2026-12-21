<?php

namespace App\Http\Controllers;

use App\Models\Employee;
use App\Models\Visit;
use Closure;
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
        $visit = Visit::create($request->validate($this->rules($request)));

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
            'report:report_id,visit_id,status',
        ]));
    }

    /**
     * Update the specified resource in storage.
     */
    public function update(Request $request, int $visit)
    {
        $visit = Visit::visibleTo($request->user())->findOrFail($visit);

        $visit->update($request->validate($this->rules($request, true)));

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

    private function rules(Request $request, bool $partial = false): array
    {
        $required = $partial ? 'sometimes|required|' : 'required|';
        $user = $request->user();

        // The employee must be an inspector; a supervisor can only pick his own inspectors
        // Built outside the closure so an account with no employee record gets 403 on every request
        $inspectors = Employee::visibleTo($user)->whereRelation('user', 'role', 'inspector');

        $inspectorEmployee = function (string $attribute, mixed $value, Closure $fail) use ($inspectors) {
            $allowed = is_scalar($value) && $inspectors->clone()->whereKey($value)->exists();

            if (! $allowed) {
                $fail('The selected employee is not one of your inspectors');
            }
        };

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
