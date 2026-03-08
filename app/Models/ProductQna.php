<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class ProductQna extends Model
{
    use HasFactory, HasUuids;
    protected $table = 'product_qna';
    protected $keyType = 'string';
    public $incrementing = false;
    protected $fillable = [
        'product_id', 'seller_id', 'question', 'answer',
        'is_ai_generated', 'is_verified_by_seller',
        'is_approved', 'approved_by', 'sort_order',
    ];
    protected $casts = [
        'is_ai_generated'       => 'boolean',
        'is_verified_by_seller' => 'boolean',
        'is_approved'           => 'boolean',
        'sort_order'            => 'integer',
    ];
    public function product()    { return $this->belongsTo(Product::class); }
    public function seller()     { return $this->belongsTo(User::class, 'seller_id'); }
    public function approvedBy() { return $this->belongsTo(User::class, 'approved_by'); }
    public function scopeApproved($query) { return $query->where('is_approved', true)->orderBy('sort_order'); }
}
