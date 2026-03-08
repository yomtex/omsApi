<?php

namespace App\Http\Controllers\API\V1\Admin;

use App\Http\Controllers\Controller;
use App\Http\Resources\UserResource;
use App\Models\User;
use App\Models\UserRole;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Log;

/**
 * AdminUserController — Production Grade
 *
 * Full user management for admin panel:
 *   GET    /admin/users                  — paginated list with search/filter
 *   GET    /admin/users/{id}             — single user full profile
 *   PUT    /admin/users/{id}/suspend     — suspend with reason + duration
 *   PUT    /admin/users/{id}/unsuspend   — lift suspension
 *   PUT    /admin/users/{id}/block       — permanently block
 *   PUT    /admin/users/{id}/unblock     — lift block
 *   PUT    /admin/users/{id}/role        — assign / remove roles
 *   PUT    /admin/users/{id}/plan        — change seller plan
 *   DELETE /admin/users/{id}             — soft delete user
 *
 * SECURITY:
 * ─ Admin cannot self-modify (suspend/block/delete themselves)
 * ─ All actions logged with admin ID + IP for audit trail
 * ─ Input sanitised and validated
 */
class AdminUserController extends Controller
{
    // ── List ──────────────────────────────────────────────────────────────────

    public function index(Request $request): JsonResponse
    {
        $request->validate([
            'search'      => 'nullable|string|max:255',
            'user_type'   => 'nullable|in:buyer,seller',
            'status'      => 'nullable|in:active,suspended,blocked',
            'per_page'    => 'nullable|integer|min:1|max:100',
        ]);

        $query = User::query()
            ->with([
                'profile',
                'roles',
                'kycVerification',
                'sellerVerification',
                'sellerPlan',
                'wallet',
            ])
            ->withCount('products');

        // Search by name or email
        if ($request->filled('search')) {
            $q = '%' . $request->search . '%';
            $query->where(function ($qb) use ($q) {
                $qb->where('full_name', 'like', $q)
                   ->orWhere('email', 'like', $q);
            });
        }

        if ($request->filled('user_type')) {
            $query->where('user_type', $request->user_type);
        }

        if ($request->filled('status')) {
            match ($request->status) {
                'suspended' => $query->where('is_suspended', true),
                'blocked'   => $query->where('is_blocked', true),
                'active'    => $query->where('is_suspended', false)->where('is_blocked', false),
            };
        }

        $perPage = min($request->integer('per_page', 20), 100);
        $users   = $query->latest()->paginate($perPage);

        return response()->json([
            'data'    => $users->map(fn($u) => $this->formatUser($u)),
            'message' => 'Users retrieved',
            'meta'    => [
                'current_page' => $users->currentPage(),
                'per_page'     => $users->perPage(),
                'total'        => $users->total(),
                'last_page'    => $users->lastPage(),
            ],
        ]);
    }

    // ── Show ──────────────────────────────────────────────────────────────────

    public function show(string $id): JsonResponse
    {
        $user = User::with([
            'profile', 'roles', 'kycVerification', 'sellerVerification',
            'sellerPlan', 'wallet', 'products' => fn($q) => $q->limit(10),
            'buyerOrders' => fn($q) => $q->limit(5),
        ])->findOrFail($id);

        return response()->json([
            'data'    => $this->formatUser($user),
            'message' => 'User retrieved',
        ]);
    }

    // ── Suspend ───────────────────────────────────────────────────────────────

    public function suspend(Request $request, string $id): JsonResponse
    {
        $this->guardSelf($id);

        $request->validate([
            'reason'      => 'required|string|min:10|max:1000',
            'days'        => 'required|integer|min:1|max:9999',  // 9999 = indefinite
        ]);

        $user = User::findOrFail($id);

        $user->update([
            'is_suspended'      => true,
            'suspended_reason'  => strip_tags($request->reason),
            'suspended_until'   => $request->days >= 9999
                ? null                            // null = indefinite
                : now()->addDays($request->days),
        ]);

        $this->log('suspend', $id, ['reason' => $request->reason, 'days' => $request->days]);

        return response()->json([
            'data'    => null,
            'message' => "User suspended for {$request->days} day(s).",
        ]);
    }

    // ── Unsuspend ─────────────────────────────────────────────────────────────

    public function unsuspend(string $id): JsonResponse
    {
        $this->guardSelf($id);

        User::findOrFail($id)->update([
            'is_suspended'     => false,
            'suspended_reason' => null,
            'suspended_until'  => null,
        ]);

        $this->log('unsuspend', $id);

        return response()->json(['data' => null, 'message' => 'User unsuspended.']);
    }

    // ── Block ─────────────────────────────────────────────────────────────────

    public function block(Request $request, string $id): JsonResponse
    {
        $this->guardSelf($id);

        $request->validate([
            'reason' => 'nullable|string|max:1000',
        ]);

        User::findOrFail($id)->update([
            'is_blocked'     => true,
            'blocked_reason' => strip_tags($request->reason ?? 'Blocked by administrator'),
        ]);

        $this->log('block', $id, ['reason' => $request->reason]);

        return response()->json(['data' => null, 'message' => 'User blocked.']);
    }

    // ── Unblock ───────────────────────────────────────────────────────────────

    public function unblock(string $id): JsonResponse
    {
        $this->guardSelf($id);

        User::findOrFail($id)->update([
            'is_blocked'     => false,
            'blocked_reason' => null,
        ]);

        $this->log('unblock', $id);

        return response()->json(['data' => null, 'message' => 'User unblocked.']);
    }

    // ── Role management ───────────────────────────────────────────────────────

    public function updateRole(Request $request, string $id): JsonResponse
    {
        $this->guardSelf($id);

        $request->validate([
            'action' => 'required|in:assign,remove',
            'role'   => 'required|in:admin,moderator',
        ]);

        $user = User::findOrFail($id);

        if ($request->action === 'assign') {
            UserRole::firstOrCreate([
                'user_id' => $id,
                'role'    => $request->role,
            ]);
            $message = "Role '{$request->role}' assigned.";
        } else {
            UserRole::where('user_id', $id)->where('role', $request->role)->delete();
            $message = "Role '{$request->role}' removed.";
        }

        $this->log('role_' . $request->action, $id, ['role' => $request->role]);

        return response()->json(['data' => null, 'message' => $message]);
    }

    // ── Seller plan ───────────────────────────────────────────────────────────

    public function updatePlan(Request $request, string $id): JsonResponse
    {
        $request->validate([
            'plan_type' => 'required|in:basic,standard,premium,enterprise',
        ]);

        $user = User::with('sellerPlan')->findOrFail($id);

        if ($user->user_type !== 'seller') {
            return response()->json(['message' => 'User is not a seller.'], 422);
        }

        $planLimits = [
            'basic'      => ['max_listings' => 5,    'monthly_listings_limit' => 2,  'max_qna_generations' => 0,  'can_upload_docs' => false],
            'standard'   => ['max_listings' => 50,   'monthly_listings_limit' => 10, 'max_qna_generations' => 5,  'can_upload_docs' => true],
            'premium'    => ['max_listings' => 200,  'monthly_listings_limit' => 30, 'max_qna_generations' => 20, 'can_upload_docs' => true],
            'enterprise' => ['max_listings' => 99999,'monthly_listings_limit' => 0,  'max_qna_generations' => 50, 'can_upload_docs' => true],
        ];

        $limits = $planLimits[$request->plan_type];

        if ($user->sellerPlan) {
            $user->sellerPlan->update(array_merge(['plan_type' => $request->plan_type], $limits));
        } else {
            $user->sellerPlan()->create(array_merge([
                'plan_type'    => $request->plan_type,
                'is_active'    => true,
                'activated_by' => auth()->id(),
                'activated_at' => now(),
            ], $limits));
        }

        $this->log('plan_update', $id, ['plan' => $request->plan_type]);

        return response()->json([
            'data'    => null,
            'message' => "Plan updated to {$request->plan_type}.",
        ]);
    }

    // ── Soft delete ───────────────────────────────────────────────────────────

    public function destroy(string $id): JsonResponse
    {
        $this->guardSelf($id);

        $user = User::findOrFail($id);
        $user->delete(); // uses SoftDeletes if set up on User model

        $this->log('delete', $id);

        return response()->json(['data' => null, 'message' => 'User deleted.']);
    }

    // ── Private helpers ───────────────────────────────────────────────────────

    /**
     * Prevent admins from taking actions on their own account.
     */
    private function guardSelf(string $userId): void
    {
        if ($userId === auth()->id()) {
            abort(403, 'You cannot perform this action on your own account.');
        }
    }

    /**
     * Log admin actions for audit trail.
     */
    private function log(string $action, string $targetId, array $extra = []): void
    {
        Log::channel('audit')->info("Admin action: {$action}", array_merge([
            'admin_id'  => auth()->id(),
            'target_id' => $targetId,
            'ip'        => request()->ip(),
        ], $extra));
    }

    /**
     * Format a user for the API response.
     */
    private function formatUser(User $u): array
    {
        return [
            'user_id'       => $u->id,
            'email'         => $u->email,
            'full_name'     => $u->full_name ?? $u->profile?->full_name,
            'user_type'     => $u->user_type,
            'avatar_url'    => $u->profile?->avatar_url,
            'is_suspended'  => (bool) ($u->is_suspended ?? false),
            'is_blocked'    => (bool) ($u->is_blocked ?? false),
            'suspended_reason' => $u->suspended_reason,
            'suspended_until'  => $u->suspended_until?->toIso8601String(),
            'roles'         => $u->roles->pluck('role')->toArray(),
            'kyc_level'     => $u->kycVerification?->kyc_level ?? 0,
            'trust_score'   => $u->sellerVerification?->trust_score ?? 0,
            'seller_plan'   => $u->sellerPlan ? [
                'plan_type'             => $u->sellerPlan->plan_type,
                'listings_used'         => $u->sellerPlan->listings_used,
                'max_listings'          => $u->sellerPlan->max_listings,
                'monthly_listings_used' => $u->sellerPlan->monthly_listings_used,
            ] : null,
            'wallet_balance'  => $u->wallet?->balance ?? 0,
            'products_count'  => $u->products_count ?? 0,
            'created_at'      => $u->created_at?->toIso8601String(),
        ];
    }
}