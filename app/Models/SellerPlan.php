<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class SellerPlan extends Model
{
    use HasFactory, HasUuids;

    protected $keyType = 'string';
    public $incrementing = false;

    protected $fillable = [
        'user_id', 'plan_type', 'max_listings', 'listings_used',
        'monthly_listings_limit', 'monthly_listings_used', 'monthly_reset_at',
        'max_qna_generations', 'qna_generations_used',
        'can_upload_docs', 'featured_listings', 'is_active',
        'activated_by', 'activated_at', 'expires_at',
    ];

    protected $casts = [
        'can_upload_docs'        => 'boolean',
        'is_active'              => 'boolean',
        'max_listings'           => 'integer',
        'listings_used'          => 'integer',
        'monthly_listings_limit' => 'integer',
        'monthly_listings_used'  => 'integer',
        'max_qna_generations'    => 'integer',
        'qna_generations_used'   => 'integer',
        'featured_listings'      => 'integer',
        'activated_at'           => 'datetime',
        'expires_at'             => 'datetime',
        'monthly_reset_at'       => 'datetime',
    ];

    // ── Plan limits per plan_type ──────────────────────────────────────────────
    private const PLAN_LIMITS = [
        'basic'      => ['monthly_listings' => 2,  'max_qna' => 0],
        'standard'   => ['monthly_listings' => 10, 'max_qna' => 5],
        'premium'    => ['monthly_listings' => 30, 'max_qna' => 20],
        'enterprise' => ['monthly_listings' => 0,  'max_qna' => 50], // 0 = unlimited
    ];

    public function user() { return $this->belongsTo(User::class, 'user_id'); }

    // ── Listings ───────────────────────────────────────────────────────────────

    public function canAddListing(): bool
    {
        if (! $this->is_active) return false;

        // Check overall plan limit
        if ($this->listings_used >= $this->max_listings) return false;

        // Check monthly limit (0 = unlimited)
        $monthlyLimit = $this->getMonthlyListingsLimit();
        if ($monthlyLimit === 0) return true;

        $this->resetMonthlyCounterIfNeeded();
        return $this->monthly_listings_used < $monthlyLimit;
    }

    public function incrementMonthlyListings(): void
    {
        $this->resetMonthlyCounterIfNeeded();
        $this->increment('monthly_listings_used');
    }

    public function getMonthlyListingsLimit(): int
    {
        return self::PLAN_LIMITS[$this->plan_type]['monthly_listings'] ?? 2;
    }

    public function getRemainingMonthlyListings(): int
    {
        $limit = $this->getMonthlyListingsLimit();
        if ($limit === 0) return PHP_INT_MAX; // unlimited
        $this->resetMonthlyCounterIfNeeded();
        return max(0, $limit - $this->monthly_listings_used);
    }

    // ── Q&A Generation ─────────────────────────────────────────────────────────

    public function hasQnaAccess(): bool
    {
        return in_array($this->plan_type, ['standard', 'premium', 'enterprise']);
    }

    public function canGenerateQna(): bool
    {
        if (! $this->hasQnaAccess()) return false;
        $max = $this->maxQnaCount();
        if ($max === 0) return true; // unlimited
        return $this->qna_generations_used < $max;
    }

    public function maxQnaCount(): int
    {
        return match($this->plan_type) {
            'standard'   => 5,
            'premium'    => 20,
            'enterprise' => 50,
            default      => 0,
        };
    }

    public function remainingQnaGenerations(): int
    {
        $max = $this->maxQnaCount();
        if ($max === 0) return PHP_INT_MAX;
        return max(0, $max - $this->qna_generations_used);
    }

    // ── Doc Access ─────────────────────────────────────────────────────────────

    public function hasDocAccess(): bool
    {
        return $this->can_upload_docs;
    }

    // ── Helpers ────────────────────────────────────────────────────────────────

    /**
     * Reset monthly counter if we're in a new month
     */
    private function resetMonthlyCounterIfNeeded(): void
    {
        $now = now();

        // If never reset or last reset was in a previous month
        if (
            is_null($this->monthly_reset_at) ||
            $this->monthly_reset_at->month !== $now->month ||
            $this->monthly_reset_at->year  !== $now->year
        ) {
            $this->update([
                'monthly_listings_used' => 0,
                'monthly_reset_at'      => $now->startOfMonth(),
            ]);
        }
    }
}