<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class SellerReview extends Model
{
    use HasFactory, HasUuids;

    protected $keyType = 'string';
    public $incrementing = false;

    protected $fillable = ['seller_id', 'reviewer_id', 'rating', 'review_text'];

    protected $casts = ['rating' => 'integer'];

    public function seller()   { return $this->belongsTo(User::class, 'seller_id'); }
    public function reviewer() { return $this->belongsTo(User::class, 'reviewer_id'); }
}
