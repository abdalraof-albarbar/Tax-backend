<?php

namespace App\Http\Controllers;

use App\Http\Controllers\Concerns\ServesReportFiles;
use App\Models\Employee;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;

class EmployeeController extends Controller
{
    use ServesReportFiles;

    /**
     * Display a listing of the resource.
     */
    public function index(Request $request)
    {
        $employees = Employee::visibleTo($request->user())->orderBy('employee_no')->paginate(20);
        return response()->json($employees);
    }

    /**
     * Store a newly created resource in storage.
     */
    public function store(Request $request)
    {
        $data = $request->validate([
            'employee_no' => 'required|string|max:255|unique:employees,employee_no',
            'supervisor_no' => 'nullable|exists:employees,employee_no',
            'title' => 'required|string|max:255',
            'user_id' => 'required|exists:users,id|unique:employees,user_id',
            'region_id' => 'required|exists:regions,region_id',
        ]);
        $employee = Employee::create($data);
        return response()->json($employee, 201);
    }

    /**
     * Display the specified resource.
     */
    public function show(Request $request, string $employee)
    {
        $employee = Employee::visibleTo($request->user())->findOrFail($employee);
        return response()->json($employee);
    }

    /**
     * Update the specified resource in storage.
     */
    public function update(Request $request, Employee $employee)
    {
        $data = $request->validate([
            'supervisor_no' => 'sometimes|nullable|exists:employees,employee_no',
            'title' => 'sometimes|required|string|max:255',
            'region_id' => 'sometimes|required|exists:regions,region_id',
        ]);
        $employee->update($data);
        return response()->json($employee);
    }

    /**
     * Remove the specified resource from storage.
     */
    public function destroy(Employee $employee)
    {
        abort_if(
            $employee->visits()->withTrashed()->exists()
                || $employee->supervisedVisits()->withTrashed()->exists()
                || $employee->subordinates()->exists(),
            409,
            'This employee still has visits or subordinates'
        );
        $employee->delete();

        // the row is really deleted, so its photo is not needed any more
        if ($employee->photo_url !== null) {
            Storage::disk(self::REPORT_FILES_DISK)->delete($employee->photo_url);
        }

        return response()->json(null, 204);
    }
}
