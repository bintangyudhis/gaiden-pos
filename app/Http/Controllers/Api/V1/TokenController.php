<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Laravel\Sanctum\PersonalAccessToken;

class TokenController extends Controller
{
    /**
     * Daftar token milik pengguna yang sedang masuk. Token mentah
     * tidak pernah ditampilkan lagi setelah dibuat.
     */
    public function index(Request $request): JsonResponse
    {
        $tokens = $request->user()->tokens()
            ->orderByDesc('created_at')
            ->get(['id', 'name', 'abilities', 'last_used_at', 'expires_at', 'created_at']);

        return response()->json($tokens);
    }

    /**
     * Buat token baru. Token mentah hanya muncul di respons ini,
     * simpan baik-baik karena tidak bisa dilihat lagi.
     */
    public function store(Request $request): JsonResponse
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:100'],
            'expires_in_days' => ['nullable', 'integer', 'min:1', 'max:365'],
        ]);

        $expiresAt = isset($data['expires_in_days'])
            ? now()->addDays((int) $data['expires_in_days'])
            : null;

        $token = $request->user()->createToken($data['name'], ['*'], $expiresAt);

        return response()->json([
            'id' => $token->accessToken->id,
            'name' => $token->accessToken->name,
            'token' => $token->plainTextToken,
            'expires_at' => $token->accessToken->expires_at,
            'created_at' => $token->accessToken->created_at,
        ], 201);
    }

    /**
     * Cabut token milik sendiri. Token orang lain tidak bisa dicabut
     * dari sini (id dicari hanya di dalam token milik pengguna).
     */
    public function destroy(Request $request, int $id): JsonResponse
    {
        $token = $request->user()->tokens()->findOrFail($id);
        $token->delete();

        return response()->json(['message' => 'Token dicabut.']);
    }
}
