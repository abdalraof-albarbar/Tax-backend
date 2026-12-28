<?php

namespace App\Models;


use Illuminate\Foundation\Auth\User as Authenticatable;

use Illuminate\Notifications\Notifiable;
use Laravel\Sanctum\HasApiTokens;

class User extends Authenticatable
{
    use HasApiTokens, Notifiable;
// public $timestamps = false;
    protected $fillable = [
        'name',
        'email',
        'password',
     

    ];
    //each employee has one user and each user has one employee
    public function employee()
    {
        return $this->hasOne(Employee::class);
    }

    protected $hidden = [
        'password',
      
    ];

protected $casts = [
    'password' => 'hashed',
];
}
