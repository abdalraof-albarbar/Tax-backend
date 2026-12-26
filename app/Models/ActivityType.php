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

    // the template questions, in the order they are shown
    public function questions(): HasMany
    {
        return $this->hasMany(Question::class, 'activity_type_id', 'activity_type_id')->orderBy('position');
    }
}
