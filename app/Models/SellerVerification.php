<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class SellerVerification extends Model
{
    use HasFactory, HasUuids;
    protected $keyType = 'string';
    public $incrementing = false;
    protected $fillable = [
        'user_id', 'phone_verified', 'email_verified', 'id_verified',
        'business_verified', 'total_sales', 'trust_score',
        'verification_level', 'badges', 'verified_at',
    ];
    protected $casts = [
        'phone_verified'    => 'boolean',
        'email_verified'    => 'boolean',
        'id_verified'       => 'boolean',
        'business_verified' => 'boolean',
        'total_sales'       => 'integer',
        'trust_score'       => 'integer',
        'badges'            => 'array',
        'verified_at'       => 'datetime',
    ];
    public function user() { return $this->belongsTo(User::class, 'user_id'); }
}
