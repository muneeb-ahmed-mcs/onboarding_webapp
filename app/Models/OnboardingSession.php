<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Str;
use Carbon\Carbon;

class OnboardingSession extends Model
{
    protected $fillable = [
        'token','full_name','email','password_hash','company_name','subdomain',
        'company_meta','billing_name','billing_address','billing_country','billing_phone','status','expires_at'
    ];

    protected $casts = [
        'company_meta' => 'array',
        'expires_at' => 'datetime',
    ];

    public static function createNew(array $data = [])
    {
        $token = Str::random(40);
        $data['token'] = $token;
        $data['expires_at'] = Carbon::now()->addDays(7); // expiry policy
        return static::create($data);
    }

    public function isExpired()
    {
        return $this->expires_at && $this->expires_at->isPast();
    }
}
