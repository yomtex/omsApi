<?php

namespace App\Http\Controllers\API\V1\Auth;

use App\Http\Controllers\Controller;
use App\Http\Requests\Auth\LoginRequest;
use App\Http\Requests\Auth\RegisterRequest;
use App\Http\Resources\UserResource;
use App\Models\User;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
// REPLACE WITH:
use PHPOpenSourceSaver\JWTAuth\Facades\JWTAuth;
use PHPOpenSourceSaver\JWTAuth\Exceptions\JWTException;

class AuthController extends Controller
{
    public function register(RegisterRequest $request): JsonResponse
    {
        $user = DB::transaction(function () use ($request) {
            $user = User::create([
                'email'     => $request->email,
                'password'  => Hash::make($request->password),
                'full_name' => $request->full_name,
                'user_type' => $request->user_type,
            ]);

            $user->profile()->create([
                'full_name' => $request->full_name,
                'user_type' => $request->user_type,
                'is_seller' => $request->user_type === 'seller',
            ]);

            $user->wallet()->create(['balance' => 0, 'currency' => 'NGN']);
            $user->kycVerification()->create(['email_verified' => false, 'kyc_level' => 0]);
            $user->sellerPlan()->create(['plan_type' => 'basic', 'max_listings' => 5]);
            $user->sellerVerification()->create(['verification_level' => 'basic']);

            if (User::count() === 1) {
                $user->roles()->create(['role' => 'admin']);
            }

            return $user;
        });

        $token = JWTAuth::fromUser($user);

        return response()->json([
            'data' => [
                'user'       => new UserResource($user->load('profile', 'kycVerification', 'sellerPlan', 'roles')),
                'token'      => $token,
                'token_type' => 'bearer',
                'expires_in' => config('jwt.ttl') * 60,
            ],
            'message' => 'Registration successful. Please verify your email.',
        ], 201);
    }

    public function login(LoginRequest $request): JsonResponse
    {
        try {
            if (! $token = JWTAuth::attempt($request->only('email', 'password'))) {
                return response()->json(['message' => 'Invalid credentials.'], 401);
            }
        } catch (JWTException $e) {
            return response()->json(['message' => 'Could not create token.'], 500);
        }

        $user = auth()->user();

        if ($user->profile?->is_suspended) {
            JWTAuth::invalidate();
            return response()->json([
                'message' => 'Your account has been suspended. Reason: ' . ($user->profile->suspended_reason ?? 'N/A'),
            ], 403);
        }

        if ($user->profile?->is_blocked) {
            JWTAuth::invalidate();
            return response()->json(['message' => 'Your account has been permanently blocked.'], 403);
        }

        return response()->json([
            'data' => [
                'user'       => new UserResource($user->load('profile', 'kycVerification', 'sellerPlan', 'roles')),
                'token'      => $token,
                'token_type' => 'bearer',
                'expires_in' => config('jwt.ttl') * 60,
            ],
            'message' => 'Login successful',
        ]);
    }

    public function logout(): JsonResponse
    {
        try {
            JWTAuth::invalidate(JWTAuth::getToken());
        } catch (JWTException $e) {
            // already invalid – that's fine
        }
        return response()->json(['data' => null, 'message' => 'Logged out successfully']);
    }

    public function refresh(): JsonResponse
    {
        try {
            $token = JWTAuth::refresh(JWTAuth::getToken());
        } catch (JWTException $e) {
            return response()->json(['message' => 'Token cannot be refreshed. Please login again.'], 401);
        }
        return response()->json([
            'data' => [
                'token'      => $token,
                'token_type' => 'bearer',
                'expires_in' => config('jwt.ttl') * 60,
            ],
        ]);
    }

    public function user(): JsonResponse
    {
        $user = auth()->user()->load('profile', 'kycVerification', 'sellerPlan', 'sellerVerification', 'roles');
        return response()->json(['data' => new UserResource($user)]);
    }
}
