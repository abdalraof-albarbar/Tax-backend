<?php

namespace App\Models;
use Illuminate\Database\Eloquent\Relations\HasMany;

use Illuminate\Database\Eloquent\Model;

class Region extends Model
{
    protected $fillable = ['name'];

      protected $primaryKey = 'region_id';
          public function employees(): HasMany
    {
        return $this->hasMany(Employee::class, 'region_id', 'region_id');
    }
        public function businesses(): HasMany
    {
        return $this->hasMany(Business::class, 'region_id', 'region_id');
    }
}
