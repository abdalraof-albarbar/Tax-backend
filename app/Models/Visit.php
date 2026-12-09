<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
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

    public function report(): HasOne
    {
        return $this->hasOne(Report::class, 'visit_id', 'visit_id');
    }
}
