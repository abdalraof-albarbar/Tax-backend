<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ReportPhoto extends Model
{
    protected $fillable = ['photo_url', 'report_id'];

     protected $primaryKey = 'photo_id';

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