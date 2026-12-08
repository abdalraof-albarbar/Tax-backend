<?php

namespace App\Models;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\DB;

class Report extends Model
{
    protected $fillable = ['location', 'report_time', 'qr_code', 'status', 'visit_id'];

    // geography point (PostGIS): longitude first, then latitude.
    // The numbers go in as ? bindings, never inside the SQL text.
    public static function createWithLocation(array $data): Report
    {
        $row = DB::selectOne(
            'insert into reports (location, report_time, qr_code, status, visit_id, created_at, updated_at)
             values (ST_SetSRID(ST_MakePoint(?, ?), 4326)::geography, ?, ?, ?, ?, now(), now())
             returning report_id',
            [$data['longitude'], $data['latitude'], $data['report_time'], $data['qr_code'], $data['status'], $data['visit_id']]
        );

        // return latitude/longitude as numbers instead of the binary location
        return self::selectRaw('*, ST_Y(location::geometry) as latitude, ST_X(location::geometry) as longitude')
            ->findOrFail($row->report_id)
            ->makeHidden('location');
    }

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
