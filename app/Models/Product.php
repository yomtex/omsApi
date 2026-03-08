<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Product extends Model
{
    use HasFactory, HasUuids;

    protected $keyType = 'string';
    public $incrementing = false;

    protected $fillable = [
        'seller_id', 'title', 'description', 'category', 'subcategory',
        'price', 'condition', 'location', 'images', 'features',
        'status', 'approval_status', 'views', 'approved_by', 'approved_at',
        'rejection_reason',
    ];

    protected $casts = [
        'price'       => 'decimal:2',
        'images'      => 'array',
        'features'    => 'array',
        'views'       => 'integer',
        'approved_at' => 'datetime',
    ];

    // ─── Relationships ────────────────────────────────────────────────

    public function seller()
    {
        return $this->belongsTo(User::class, 'seller_id');
    }

    public function category()
    {
        return $this->belongsTo(Category::class, 'category', 'slug');
    }

    public function reviews()
    {
        return $this->hasMany(ProductReview::class);
    }

    public function documents()
    {
        return $this->hasMany(ProductDocument::class);
    }

    public function qna()
    {
        return $this->hasMany(ProductQna::class);
    }

    public function orders()
    {
        return $this->hasMany(Order::class);
    }

    public function imageHashes()
    {
        return $this->hasMany(ImageHash::class);
    }

    public function imageMetadata()
    {
        return $this->hasMany(ImageMetadata::class);
    }

    public function conversations()
    {
        return $this->hasMany(Conversation::class);
    }

    // ─── Scopes ───────────────────────────────────────────────────────

    public function scopeApproved($query)
    {
        return $query->where('approval_status', 'approved');
    }

    public function scopeActive($query)
    {
        return $query->where('status', 'active');
    }

    public function scopeSearch($query, string $term)
    {
        return $query->where(function ($q) use ($term) {
            $q->where('title', 'like', "%{$term}%")
              ->orWhere('description', 'like', "%{$term}%");
        });
    }
}
