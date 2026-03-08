<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class KycVerification extends Model
{
    use HasFactory, HasUuids;
    protected $keyType = 'string';
    public $incrementing = false;
    protected $fillable = [
        'user_id', 'email_verified', 'phone_verified', 'phone_number',
        'id_type', 'id_number', 'id_document_url', 'id_verification_status',
        'id_verified_at', 'id_rejected_reason', 'selfie_url',
        'address_proof_url', 'kyc_level', 'verified_by',
    ];
    protected $casts = [
        'email_verified'  => 'boolean',
        'phone_verified'  => 'boolean',
        'kyc_level'       => 'integer',
        'id_verified_at'  => 'datetime',
    ];
    public function user()       { return $this->belongsTo(User::class, 'user_id'); }
    public function verifiedBy() { return $this->belongsTo(User::class, 'verified_by'); }
}
