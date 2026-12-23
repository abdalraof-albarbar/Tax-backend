<?php

namespace App\Models;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;

class Report extends Model
{
    protected $fillable = ['report_time', 'qr_code', 'visit_id'];

    protected $primaryKey = 'report_id';
    // Only reports of visits this user may see (see Visit::scopeVisibleTo)
    public function scopeVisibleTo(Builder $query, User $user): Builder
    {
        return $query->whereIn('visit_id', Visit::visibleTo($user)->select('visit_id'));
    }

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
}
