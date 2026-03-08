<?php namespace App\Models;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;

class ImageHash extends Model {
    use HasUuids;
    protected $keyType = 'string'; public $incrementing = false; public $timestamps = false;
    protected $fillable = ['hash', 'image_url', 'product_id', 'uploaded_by'];
    protected $casts = ['created_at' => 'datetime'];
    public function product()    { return $this->belongsTo(Product::class); }
    public function uploadedBy() { return $this->belongsTo(User::class, 'uploaded_by'); }
}
