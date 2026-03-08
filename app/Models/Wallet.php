<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Wallet extends Model
{
    use HasFactory, HasUuids;

    protected $keyType = 'string';
    public $incrementing = false;

    protected $fillable = ['user_id', 'balance', 'currency', 'is_frozen'];

    protected $casts = [
        'balance'   => 'decimal:2',
        'is_frozen' => 'boolean',
    ];

    public function user()         { return $this->belongsTo(User::class, 'user_id'); }
    public function transactions() { return $this->hasMany(WalletTransaction::class); }

    public function credit(float $amount, string $description = '', string $reference = '', array $meta = []): WalletTransaction
    {
        $before = (float) $this->balance;
        $this->increment('balance', $amount);
        return $this->transactions()->create([
            'user_id'        => $this->user_id,
            'type'           => 'credit',
            'amount'         => $amount,
            'balance_before' => $before,
            'balance_after'  => $before + $amount,
            'description'    => $description,
            'reference'      => $reference,
            'status'         => 'completed',
            'metadata'       => $meta,
        ]);
    }

    public function debit(float $amount, string $description = '', string $reference = '', array $meta = []): WalletTransaction
    {
        $before = (float) $this->balance;
        $this->decrement('balance', $amount);
        return $this->transactions()->create([
            'user_id'        => $this->user_id,
            'type'           => 'debit',
            'amount'         => $amount,
            'balance_before' => $before,
            'balance_after'  => $before - $amount,
            'description'    => $description,
            'reference'      => $reference,
            'status'         => 'completed',
            'metadata'       => $meta,
        ]);
    }
}
