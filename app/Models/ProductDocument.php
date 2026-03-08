<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;

class ProductDocument extends Model
{
    use HasUuids;
    protected $keyType = 'string';
    public $incrementing = false;
    public $timestamps = false;
    protected $fillable = [
        'product_id', 'seller_id', 'document_name',
        'document_type', 'document_url', 'is_verified',
        'verified_by', 'verified_at',
    ];
    protected $casts = [
        'is_verified' => 'boolean',
        'verified_at' => 'datetime',
        'created_at'  => 'datetime',
    ];
    public function product()    { return $this->belongsTo(Product::class); }
    public function seller()     { return $this->belongsTo(User::class, 'seller_id'); }
    public function verifiedBy() { return $this->belongsTo(User::class, 'verified_by'); }
}
