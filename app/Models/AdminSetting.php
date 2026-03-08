<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Crypt;

class AdminSetting extends Model
{
    use HasUuids;
    protected $keyType = 'string';
    public $incrementing = false;
    protected $fillable = ['key', 'value', 'is_encrypted', 'updated_by'];
    protected $casts = ['is_encrypted' => 'boolean'];

    public function getValueAttribute($value): ?string
    {
        if ($this->is_encrypted && $value) {
            try { return Crypt::decryptString($value); } catch (\Exception $e) { return null; }
        }
        return $value;
    }

    public function setValueAttribute($value): void
    {
        $this->attributes['value'] = ($this->is_encrypted && $value)
            ? Crypt::encryptString($value)
            : $value;
    }

    public static function get(string $key, mixed $default = null): mixed
    {
        return static::where('key', $key)->first()?->value ?? $default;
    }
}
