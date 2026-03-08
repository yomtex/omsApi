<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;

class Profile extends Model
{
    use HasUuids;

    protected $keyType = 'string';
    public $incrementing = false;

    protected $fillable = [
        'user_id', 'full_name', 'avatar_url', 'phone', 'location',
        'is_seller', 'user_type', 'is_suspended', 'is_blocked',
        'suspended_reason', 'suspended_at', 'blocked_at',
    ];

    protected $casts = [
        'is_seller'    => 'boolean',
        'is_suspended' => 'boolean',
        'is_blocked'   => 'boolean',
        'suspended_at' => 'datetime',
        'blocked_at'   => 'datetime',
    ];

    public function user()
    {
        return $this->belongsTo(User::class, 'user_id');
    }
}
