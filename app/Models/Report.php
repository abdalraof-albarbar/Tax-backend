<?php

namespace App\Models;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;

class Report extends Model
{
    protected $fillable = ['location', 'report_time', 'qr_code', 'status', 'visit_id'];

    public static function createWithLocation(array $data): Report
    {
        // PostGIS reads this text as a point: longitude first, then latitude
        $data['location'] = "SRID=4326;POINT({$data['longitude']} {$data['latitude']})";

        // latitude/longitude are not in $fillable, so create() skips them
        $report = Report::create($data);

        // read it again to return latitude/longitude as numbers
        return Report::selectRaw('*, ST_Y(location::geometry) as latitude, ST_X(location::geometry) as longitude')
            ->findOrFail($report->report_id)
            ->makeHidden('location');
    }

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
    public function violationTypes(): BelongsToMany
{
    return $this->belongsToMany(
        ViolationType::class, 'report_violations',
        'report_id', 'violation_type_id',
        'report_id', 'violation_type_id'
    );
}
}
