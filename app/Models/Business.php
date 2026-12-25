<?php

namespace App\Models;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Model;

class Business extends Model
{
    protected $fillable = ['tax_number', 'name', 'activity_type_id', 'is_active', 'location', 'region_id'];
    protected $hidden = ['location'];

   protected $primaryKey = 'tax_number';
    public $incrementing = false;
    protected $keyType = 'string';

    // Adds the location as two numbers
    public function scopeWithLocation(Builder $query): Builder
    {
        return $query->select('businesses.*')->selectRaw(
            'ST_Y(location::geometry) as latitude, ST_X(location::geometry) as longitude'
        );
    }

        public function region(): BelongsTo
    {
        return $this->belongsTo(Region::class, 'region_id', 'region_id');
    }

    public function activityType(): BelongsTo
    {
        return $this->belongsTo(ActivityType::class, 'activity_type_id', 'activity_type_id');
    }

    public function visits(): HasMany
    {
        return $this->hasMany(Visit::class, 'tax_number', 'tax_number');
    }
    
    
}
