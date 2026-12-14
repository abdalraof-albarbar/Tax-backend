<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class ActivityType extends Model
{
    protected $primaryKey = 'activity_type_id';
    protected $fillable = ['name'];

    public function businesses(): HasMany
    {
        return $this->hasMany(Business::class, 'activity_type_id', 'activity_type_id');
    }

    public function tasks(): HasMany
    {
        return $this->hasMany(Task::class, 'activity_type_id', 'activity_type_id');
    }
}
