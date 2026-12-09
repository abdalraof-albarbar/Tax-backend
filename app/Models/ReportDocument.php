<?php

namespace App\Models;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;

class ReportDocument extends Model
{
    protected $fillable = ['document_url', 'report_id'];

       protected $primaryKey = 'document_id';

    // Only files of reports this user may see (see Report::scopeVisibleTo)
    public function scopeVisibleTo(Builder $query, User $user): Builder
    {
        return $query->whereIn('report_id', Report::visibleTo($user)->select('report_id'));
    }

    public function report(): BelongsTo
    {
        return $this->belongsTo(Report::class, 'report_id', 'report_id');
    }
}
