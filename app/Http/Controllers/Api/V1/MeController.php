<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Models\Outlet;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class MeController extends Controller
{
    /**
     * Profil pengguna pemilik token: nama, email, peran, dan outlet asal.
     * Dipakai integrasi untuk memastikan token yang dipakai sudah benar.
     */
    public function show(Request $request): JsonResponse
    {
        $user = $request->user();

        return response()->json([
            'id' => $user->id,
            'name' => $user->name,
            'email' => $user->email,
            'roles' => $user->getRoleNames()->values(),
            'outlet_id' => $user->outlet_id,
            'outlet' => $user->outlet ? ['id' => $user->outlet->id, 'name' => $user->outlet->name] : null,
        ]);
    }

    /**
     * Outlet yang boleh dipakai token ini. Kasir dengan outlet asal
     * hanya melihat outletnya sendiri, sama seperti di layar kasir web.
     */
    public function outlets(Request $request): JsonResponse
    {
        $user = $request->user();

        $query = Outlet::where('is_active', true)->orderBy('name');

        if ($user->outlet_id && ! $user->hasRole('owner') && ! $user->hasRole('admin')) {
            $query->where('id', $user->outlet_id);
        }

        return response()->json($query->get(['id', 'name', 'code']));
    }
}
