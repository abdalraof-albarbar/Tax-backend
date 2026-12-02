<?php

namespace App\Models;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;

use Illuminate\Database\Eloquent\Model;

class ViolationType extends Model
{
       protected $primaryKey = 'violation_type_id';

    public function reports(): BelongsToMany
    {
        return $this->belongsToMany(
            Report::class, 'report_violations',
            'violation_type_id', 'report_id',
            'violation_type_id', 'report_id'
        );
    }
}
