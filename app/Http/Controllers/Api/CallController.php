<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\CallSession;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class CallController extends Controller
{
    public function start(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'call_id' => ['required', 'string', 'max:255'],
            'tenant_name' => ['required', 'string', 'max:255'],
            'caller_role' => ['required', 'in:tenant,owner'],
        ]);

        $session = CallSession::updateOrCreate(
            ['call_id' => $validated['call_id']],
            [
                'tenant_name' => $validated['tenant_name'],
                'caller_role' => $validated['caller_role'],
                'status' => 'ringing',
            ]
        );

        return response()->json([
            'status' => true,
            'message' => 'Panggilan dimulai',
            'data' => $this->formatSession($session),
        ], $session->wasRecentlyCreated ? 201 : 200);
    }

    public function active(Request $request): JsonResponse
    {
        $query = CallSession::where('status', 'ringing');

        if ($request->filled('tenant_name')) {
            $query->where('tenant_name', $request->query('tenant_name'));
        }

        $session = $query->latest('updated_at')->latest('id')->first();

        return response()->json([
            'status' => true,
            'data' => $session ? $this->formatSession($session) : null,
        ]);
    }

    public function accept(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'call_id' => ['required', 'string', 'max:255'],
        ]);

        $session = CallSession::where('call_id', $validated['call_id'])->first();

        if (! $session) {
            return response()->json([
                'status' => false,
                'message' => 'Sesi panggilan tidak ditemukan',
            ], 404);
        }

        $session->update(['status' => 'accepted']);

        return response()->json([
            'status' => true,
            'message' => 'Panggilan diterima',
            'data' => $this->formatSession($session),
        ]);
    }

    public function end(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'call_id' => ['required', 'string', 'max:255'],
        ]);

        $session = CallSession::where('call_id', $validated['call_id'])->first();

        if (! $session) {
            return response()->json([
                'status' => false,
                'message' => 'Sesi panggilan tidak ditemukan',
            ], 404);
        }

        $session->update(['status' => 'ended']);

        return response()->json([
            'status' => true,
            'message' => 'Panggilan diakhiri',
            'data' => $this->formatSession($session),
        ]);
    }

    private function formatSession(CallSession $session): array
    {
        return [
            'id' => $session->id,
            'call_id' => $session->call_id,
            'tenant_name' => $session->tenant_name,
            'caller_role' => $session->caller_role,
            'status' => $session->status,
            'created_at' => $session->created_at?->toIso8601String(),
            'updated_at' => $session->updated_at?->toIso8601String(),
        ];
    }
}
