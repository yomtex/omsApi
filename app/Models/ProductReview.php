<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class ProductReview extends Model
{
    use HasFactory, HasUuids;

    protected $keyType = 'string';
    public $incrementing = false;

    protected $fillable = [
        'product_id', 'order_id', 'reviewer_id',
        'seller_id', 'rating', 'review_text',
    ];

    protected $casts = ['rating' => 'integer'];

    public function product()   { return $this->belongsTo(Product::class); }
    public function order()     { return $this->belongsTo(Order::class); }
    public function reviewer()  { return $this->belongsTo(User::class, 'reviewer_id'); }
    public function seller()    { return $this->belongsTo(User::class, 'seller_id'); }
}
