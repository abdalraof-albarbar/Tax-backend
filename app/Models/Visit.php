<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasOne;

class Visit extends Model
{
    protected $primaryKey = 'visit_id';
    protected $fillable = ['visit_date', 'status', 'risk_level', 'tax_number', 'employee_no'];

    public function business(): BelongsTo
    {
        return $this->belongsTo(Business::class, 'tax_number', 'tax_number');
    }

    public function employee(): BelongsTo
    {
        return $this->belongsTo(Employee::class, 'employee_no', 'employee_no');
    }

    public function tasks(): BelongsToMany
    {
        return $this->belongsToMany(Task::class, 'visit_task', 'visit_id', 'task_id')
            ->withPivot('is_done', 'done_at');
    }

    public function report(): HasOne
    {
        return $this->hasOne(Report::class, 'visit_id', 'visit_id');
    }

    /**
     * Admin sees every visit. A supervisor sees only the visits of the
     * inspectors who report to him (employees.supervisor_no = his employee_no).
     */
    public function scopeVisibleTo(Builder $query, User $user): Builder
    {
        if ($user->role === 'admin') {
            return $query;
        }

        $employee = $user->employee;
        abort_if(! $employee, 403, 'This account has no employee record');

        return $query->whereIn('employee_no', $employee->subordinates()->select('employee_no'));
    }
}
