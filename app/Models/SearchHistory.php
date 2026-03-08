<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class SearchHistory extends Model
{
    use HasFactory, HasUuids;
    protected $keyType = 'string';
    public $incrementing = false;
    public $timestamps = false;
    protected $fillable = ['user_id', 'query', 'filters'];
    protected $casts = [
        'filters'    => 'array',
        'created_at' => 'datetime',
    ];
    public function user() { return $this->belongsTo(User::class, 'user_id'); }
}
