<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class DeviceToken extends Model
{
    protected $primaryKey = 'device_token_id';
    protected $fillable = ['user_id', 'personal_access_token_id', 'token'];
}
