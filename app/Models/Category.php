<?php
// ─── Category ─────────────────────────────────────────────────────────────────
namespace App\Models;

use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Category extends Model
{
    use HasFactory, HasUuids;
    protected $keyType = 'string';
    public $incrementing = false;

    protected $fillable = [
        'name', 'slug', 'icon', 'description',
        'subcategories', 'sort_order', 'is_active',
    ];

    protected $casts = [
        'subcategories' => 'array',
        'sort_order'    => 'integer',
        'is_active'     => 'boolean',
    ];

    public function products()
    {
        return $this->hasMany(Product::class, 'category', 'slug');
    }

    public function scopeActive($query)
    {
        return $query
            ->where('is_active', true)
            ->orderBy('sort_order')
            ->withCount([
                'products as product_count' => fn($q) => $q
                    ->where('approval_status', 'approved')
                    ->where('status', 'active'),
            ]);
    }
}
