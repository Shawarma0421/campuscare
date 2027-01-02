<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Models\AuditLog;
use App\Models\Setting;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class SettingController extends Controller
{
    // Settings that must be whole numbers, with sensible limits
    private const NUMBER_RULES = [
        'max_upload_mb' => ['integer', 'between:1,20'],
        'auto_close_days' => ['integer', 'between:1,90'],
    ];

    // GET /api/v1/settings
    public function index(): JsonResponse
    {
        return response()->json([
            'data' => Setting::orderBy('key')->get(['key', 'value', 'description', 'updated_at']),
        ]);
    }

    // PATCH /api/v1/settings/{key}
    public function update(Request $request, Setting $setting): JsonResponse
    {
        $rules = self::NUMBER_RULES[$setting->key] ?? ['string', 'max:1000'];

        $data = $request->validate([
            'value' => ['required', ...$rules],
        ]);

        $old = $setting->value;
        $setting->update(['value' => (string) $data['value']]);

        AuditLog::create([
            'user_id' => $request->user()->id,
            'action' => 'setting.updated',
            'details' => "{$setting->key}: {$old} -> {$setting->value}",
            'ip_address' => $request->ip(),
            'user_agent' => $request->userAgent(),
        ]);

        return response()->json([
            'data' => $setting->only(['key', 'value', 'description', 'updated_at']),
        ]);
    }
}
