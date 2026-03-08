<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;

class ImageMetadata extends Model
{
    use HasUuids;
    protected $keyType = 'string';
    public $incrementing = false;
    public $timestamps = false;
    protected $fillable = [
        'image_url', 'product_id', 'uploaded_by', 'has_exif', 'exif_data',
        'resolution_width', 'resolution_height', 'file_size_bytes',
        'is_flagged', 'flag_reason', 'reviewed_by', 'reviewed_at',
    ];
    protected $casts = [
        'has_exif'         => 'boolean',
        'exif_data'        => 'array',
        'is_flagged'       => 'boolean',
        'resolution_width' => 'integer',
        'resolution_height'=> 'integer',
        'file_size_bytes'  => 'integer',
        'reviewed_at'      => 'datetime',
        'created_at'       => 'datetime',
    ];
    public function product()    { return $this->belongsTo(Product::class); }
    public function uploadedBy() { return $this->belongsTo(User::class, 'uploaded_by'); }
    public function reviewedBy() { return $this->belongsTo(User::class, 'reviewed_by'); }
}
