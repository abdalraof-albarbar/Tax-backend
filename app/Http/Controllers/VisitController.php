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
    public function index()
    {
          $query = Visit::query();
     $visits = $query->orderBy('visit_id')->paginate(20);
        return response()->json($visits);
    }

    /**
     * Store a newly created resource in storage.
     */
    public function store(Request $request)
    {
        $visit = Visit::create($request->validate($this->rules(), [
            'employee_no.exists' => 'The selected employee is not an inspector',
        ]));

        return response()->json($visit, 201);
    }

    /**
     * Display the specified resource.
     */
    public function show(Visit $visit)
    {
        return response()->json($visit->load([
            'business',
            'employee',
            'report:report_id,visit_id,status',
        ]));
    }

    /**
     * Update the specified resource in storage.
     */
    public function update(Request $request, Visit $visit)
    {
        $visit->update($request->validate($this->rules(true), [
            'employee_no.exists' => 'The selected employee is not an inspector',
        ]));

        return response()->json($visit);
    }

    /**
     * Remove the specified resource from storage.
     */
    public function destroy(Visit $visit)
    {
        abort_if($visit->report()->exists(), 409, 'This visit already has a report');

        $visit->delete();

        return response()->json(null, 204);
    }

    private function rules(bool $partial = false): array
    {
        $required = $partial ? 'sometimes|required|' : 'required|';
        $inspectorEmployee = Rule::exists('employees', 'employee_no')
            ->where(fn ($query) => $query->whereIn('user_id', function ($users) {
                $users->select('id')->from('users')->where('role', 'inspector');
            }));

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
