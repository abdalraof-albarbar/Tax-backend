<?php

namespace App\Models;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;

class Employee extends Model
{
    protected $fillable = ['employee_no', 'supervisor_no', 'title', 'photo_url', 'user_id', 'region_id'];

    protected $keyType = "string";
    public $incrementing = false;
    public $primaryKey = "employee_no";
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }
    public function region(): BelongsTo
    {
      return $this->belongsTo(Region::class, 'region_id', 'region_id');
    }
    public function supervisor(): BelongsTo
    {
        return $this->belongsTo(Employee::class, 'supervisor_no', 'employee_no');
    }
    public function subordinates(): HasMany      //shows the employees that are supervised by this employee
{
    return $this->hasMany(Employee::class, 'supervisor_no', 'employee_no');
}
    public function visits(): HasMany
    {
        return $this->hasMany(Visit::class, 'employee_no', 'employee_no');
    }

    public function supervisedVisits(): HasMany
    {
        return $this->hasMany(Visit::class, 'supervisor_no', 'employee_no');
    }

    /**
     * Admin sees every employee. A supervisor sees only the inspectors who
     * report to him (supervisor_no = his employee_no).
     */
    public function scopeVisibleTo(Builder $query, User $user): Builder
    {
        if ($user->role === 'admin') {
            return $query;
        }

        $employee = $user->employee;
        abort_if(! $employee, 403, 'This account has no employee record');

        return $query->where('supervisor_no', $employee->employee_no)
            ->whereRelation('user', 'role', 'inspector');
    }
}
