<?php

namespace App\Http\Controllers\API\V1;

use App\Http\Controllers\Controller;
use App\Http\Requests\Profile\UpdateProfileRequest;
use App\Http\Resources\ProfileResource;
use App\Models\Profile;
use Illuminate\Http\JsonResponse;

class ProfileController extends Controller
{
    public function index(): JsonResponse
    {
        $profiles = Profile::with('user')->paginate(20);

        return response()->json([
            'data'    => ProfileResource::collection($profiles),
            'message' => 'Profiles retrieved',
            'meta'    => [
                'current_page' => $profiles->currentPage(),
                'per_page'     => $profiles->perPage(),
                'total'        => $profiles->total(),
                'last_page'    => $profiles->lastPage(),
            ],
        ]);
    }

    public function show(string $user_id): JsonResponse
    {
        $profile = Profile::where('user_id', $user_id)->firstOrFail();
        return response()->json(['data' => new ProfileResource($profile->load('user'))]);
    }

    public function update(UpdateProfileRequest $request, string $user_id): JsonResponse
    {
        $authUser = auth()->user();

        if ($authUser->id !== $user_id && ! $authUser->isAdmin()) {
            return response()->json(['message' => 'You do not have permission to perform this action.'], 403);
        }

        $profile = Profile::where('user_id', $user_id)->firstOrFail();
        $profile->update($request->validated());

        if ($request->has('user_type')) {
            $profile->user->update(['user_type' => $request->user_type]);
        }

        return response()->json([
            'data'    => new ProfileResource($profile->fresh()),
            'message' => 'Profile updated successfully',
        ]);
    }
}
