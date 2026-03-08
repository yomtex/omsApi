<?php

namespace App\Http\Controllers\API\V1\Admin;

use App\Http\Controllers\Controller;
use App\Models\UserRole;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class AdminUserRoleController extends Controller
{
    public function index(): JsonResponse
    {
        $roles = UserRole::with('user.profile')->paginate(20);

        $data = $roles->map(fn ($r) => [
            'id'         => $r->id,
            'user_id'    => $r->user_id,
            'role'       => $r->role,
            'created_at' => $r->created_at,
            'profile'    => [
                'full_name' => $r->user?->profile?->full_name,
                'email'     => $r->user?->email,
            ],
        ]);

        return response()->json([
            'data'    => $data,
            'message' => 'Roles retrieved',
            'meta'    => [
                'current_page' => $roles->currentPage(),
                'per_page'     => $roles->perPage(),
                'total'        => $roles->total(),
                'last_page'    => $roles->lastPage(),
            ],
        ]);
    }

    public function store(Request $request): JsonResponse
    {
        $request->validate([
            'user_id' => 'required|uuid|exists:users,id',
            'role'    => 'required|in:admin,moderator,user',
        ]);

        if (UserRole::where('user_id', $request->user_id)->where('role', $request->role)->exists()) {
            return response()->json(['message' => 'User already has this role.'], 409);
        }

        $role = UserRole::create(['user_id' => $request->user_id, 'role' => $request->role]);

        return response()->json([
            'data' => [
                'id'         => $role->id,
                'user_id'    => $role->user_id,
                'role'       => $role->role,
                'created_at' => $role->created_at,
            ],
            'message' => 'Role assigned',
        ], 201);
    }

    public function destroy(string $id): JsonResponse
    {
        UserRole::findOrFail($id)->delete();
        return response()->json(['data' => null, 'message' => 'Role removed']);
    }
}
