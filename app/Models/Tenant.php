<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Tenant extends Model
{
    protected $fillable = ['name','subdomain','db_database','db_username','db_password','status','meta'];
    protected $casts = ['meta' => 'array'];
}
