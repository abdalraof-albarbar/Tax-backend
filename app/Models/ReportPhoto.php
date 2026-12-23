<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ReportPhoto extends Model
{
    use SoftDeletes;

    protected $fillable = ['photo_url', 'report_id'];

     protected $primaryKey = 'photo_id';

    // Photos are the inspector's evidence, uploaded with the report so the
    // supervisor can check it before approving the report.
    // /report-photos/{id} opens one by its own id, so this scope is needed here too:
    // without it a supervisor could change the id and see another inspector's file.
    // With it, findOrFail() returns 404. Only files of reports this user may see
    // (see Report::scopeVisibleTo).
    public function scopeVisibleTo(Builder $query, User $user): Builder
    {
        return $query->whereIn('report_id', Report::visibleTo($user)->select('report_id'));
    }

    public function report(): BelongsTo
    {
        return $this->belongsTo(Report::class, 'report_id', 'report_id');
    } 
}