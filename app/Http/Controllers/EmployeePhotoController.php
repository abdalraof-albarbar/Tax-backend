<?php

namespace App\Http\Controllers;

use App\Http\Controllers\Concerns\ServesReportFiles;
use App\Models\Employee;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;

class EmployeePhotoController extends Controller
{
    use ServesReportFiles;

    /**
     * POST /employees/{employee}/photo: save the photo, or replace the old one.
     * The admin for everyone, a supervisor only for their own inspectors (another one is 404).
     */
    public function store(Request $request, string $employee)
    {
        $employee = Employee::visibleTo($request->user())->findOrFail($employee);

        return $this->savePhoto($request, $employee);
    }

    /**
     * GET /employees/{employee}/photo: the image itself.
     * Same visibleTo as the employee, so another supervisor's inspector is 404.
     */
    public function show(Request $request, string $employee)
    {
        $employee = Employee::visibleTo($request->user())->findOrFail($employee);

        return $this->reportFileResponse($employee->photo_url);
    }

    // GET /me/photo: the signed-in person's own photo
    public function mine(Request $request)
    {
        $employee = $request->user()->employee;
        abort_if($employee === null, 404, 'This account has no employee record');

        return $this->reportFileResponse($employee->photo_url);
    }

    // POST /me/photo: a supervisor saves or replaces their own photo
    public function storeMine(Request $request)
    {
        $employee = $request->user()->employee;
        abort_if($employee === null, 404, 'This account has no employee record');

        return $this->savePhoto($request, $employee);
    }

    private function savePhoto(Request $request, Employee $employee): JsonResponse
    {
        $request->validate([
            'photo' => 'required|file|mimes:jpg,jpeg,png|max:5120',
        ]);

        $oldPath = $employee->photo_url;
        $newPath = $request->file('photo')->store('employee_photos', self::REPORT_FILES_DISK);
        abort_if($newPath === false, 500, 'The photo could not be saved');

        $employee->update(['photo_url' => $newPath]);

        // the old file goes last, so a failure above never leaves the employee without a photo
        if ($oldPath !== null) {
            Storage::disk(self::REPORT_FILES_DISK)->delete($oldPath);
        }

        return response()->json($employee);
    }
}
