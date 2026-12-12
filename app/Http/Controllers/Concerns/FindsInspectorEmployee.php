<?php

namespace App\Http\Controllers\Concerns;

use App\Models\Employee;
use Illuminate\Http\Request;

trait FindsInspectorEmployee
{
    private function employee(Request $request): Employee
    {
        $employee = $request->user()->employee;

        abort_if($employee === null, 403, 'This account has no employee record');

        return $employee;
    }
}
