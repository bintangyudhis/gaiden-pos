<?php

namespace App\Http\Controllers;

use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

class ApiTokenController extends Controller
{
    /**
     * Buat token API Sanctum dari halaman profil. Token mentah hanya
     * muncul sekali lewat session flash, tidak disimpan di mana pun.
     */
    public function store(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:100'],
            'expires_in_days' => ['nullable', 'integer', 'min:1', 'max:365'],
        ]);

        $expiresAt = isset($data['expires_in_days'])
            ? now()->addDays((int) $data['expires_in_days'])
            : null;

        $token = $request->user()->createToken($data['name'], ['*'], $expiresAt);

        return redirect()->route('profile.edit')
            ->with('plain_token', $token->plainTextToken)
            ->with('success', 'Token "'.$data['name'].'" dibuat. Salin sekarang, token ini tidak bisa dilihat lagi.');
    }

    /**
     * Cabut token milik sendiri. Token orang lain tidak bisa dicabut
     * dari sini (id dicari hanya di dalam token milik pengguna).
     */
    public function destroy(Request $request, int $id): RedirectResponse
    {
        $token = $request->user()->tokens()->findOrFail($id);
        $token->delete();

        return redirect()->route('profile.edit')
            ->with('success', 'Token dicabut.');
    }
}
