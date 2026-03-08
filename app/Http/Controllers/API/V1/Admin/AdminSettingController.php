<?php

namespace App\Http\Controllers\API\V1\Admin;

use App\Http\Controllers\Controller;
use App\Models\AdminSetting;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class AdminSettingController extends Controller
{
    public function index(): JsonResponse
    {
        $settings = AdminSetting::orderBy('key')->get()->map(fn ($s) => [
            'id'           => $s->id,
            'key'          => $s->key,
            'value'        => $s->is_encrypted ? '••••••••' : $s->value,
            'is_encrypted' => $s->is_encrypted,
            'updated_by'   => $s->updated_by,
            'created_at'   => $s->created_at,
            'updated_at'   => $s->updated_at,
        ]);

        return response()->json(['data' => $settings, 'message' => 'Settings retrieved']);
    }

    public function upsert(Request $request): JsonResponse
    {
        $request->validate([
            'key'          => 'required|string|max:100',
            'value'        => 'nullable|string',
            'is_encrypted' => 'boolean',
        ]);

        $setting = AdminSetting::updateOrCreate(
            ['key' => $request->key],
            [
                'value'        => $request->value,
                'is_encrypted' => $request->boolean('is_encrypted'),
                'updated_by'   => auth()->id(),
            ]
        );

        return response()->json([
            'data' => [
                'id'           => $setting->id,
                'key'          => $setting->key,
                'value'        => $setting->is_encrypted ? '••••••••' : $setting->value,
                'is_encrypted' => $setting->is_encrypted,
                'updated_at'   => $setting->updated_at,
            ],
            'message' => 'Setting saved',
        ]);
    }
}
