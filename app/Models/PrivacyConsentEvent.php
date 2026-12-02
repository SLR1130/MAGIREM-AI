<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class PrivacyConsentEvent extends Model
{
    public $timestamps = false;

    protected $fillable = [
        'user_id',
        'permission',
        'granted',
        'policy_version',
        'source',
        'recorded_at',
    ];

    protected $casts = [
        'granted' => 'boolean',
        'recorded_at' => 'datetime',
    ];
}
