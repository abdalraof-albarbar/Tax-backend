<?php

namespace App\Models;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Model;

class Report extends Model
{
    protected $fillable = ['location', 'report_time', 'qr_code', 'status', 'visit_id'];

        protected $primaryKey = 'report_id';
    public function visit(): BelongsTo
    {
        return $this->belongsTo(Visit::class, 'visit_id', 'visit_id');
    }
        public function photos(): HasMany
    {
        return $this->hasMany(ReportPhoto::class, 'report_id', 'report_id');
    }
       public function documents(): HasMany
    {
        return $this->hasMany(ReportDocument::class, 'report_id', 'report_id');
    }
    public function violationTypes(): BelongsToMany
{
    return $this->belongsToMany(
        ViolationType::class, 'report_violations',
        'report_id', 'violation_type_id',
        'report_id', 'violation_type_id'
    );
}
}
