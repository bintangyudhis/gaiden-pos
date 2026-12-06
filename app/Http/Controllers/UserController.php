<?php

namespace App\Http\Controllers;

use App\Models\ActivityLog;
use App\Models\Outlet;
use App\Models\User;
use App\Support\ActivityLogger;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Inertia\Inertia;
use Inertia\Response;
use Spatie\Permission\Models\Role;

class UserController extends Controller
{
    public function index(): Response
    {
        $users = User::with(['roles:id,name', 'outlet:id,name'])
            ->orderBy('name')
            ->paginate(15)
            ->withQueryString();

        return Inertia::render('Pengguna/Index', [
            'users' => $users,
            'roles' => Role::orderBy('name')->get(['id', 'name']),
            'outlets' => Outlet::where('is_active', true)->orderBy('name')->get(['id', 'name', 'code']),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:150'],
            'email' => ['required', 'string', 'email', 'max:150', 'unique:users,email'],
            'password' => ['required', 'string', 'min:8', 'confirmed'],
            'role' => ['required', 'string', Rule::in(['owner', 'admin', 'kasir'])],
            'outlet_id' => ['nullable', 'exists:outlets,id'],
        ]);

        $user = User::create([
            'name' => $data['name'],
            'email' => $data['email'],
            'password' => Hash::make($data['password']),
            'email_verified_at' => now(),
            'outlet_id' => $data['outlet_id'] ?? null,
        ]);

        $user->assignRole($data['role']);

        ActivityLogger::log(
            $request->user(),
            ActivityLog::ACTION_PENGGUNA_DIBUAT,
            'Pengguna '.$user->name.' dibuat dengan peran '.$data['role'].'.',
            $user,
        );

        return redirect()->route('pengguna.index')->with('success', 'Pengguna ditambahkan.');
    }

    public function update(Request $request, User $pengguna): RedirectResponse
    {
        $data = $request->validate([
            'role' => ['required', 'string', Rule::in(['owner', 'admin', 'kasir'])],
            'outlet_id' => ['nullable', 'exists:outlets,id'],
        ]);

        if ($pengguna->id === $request->user()->id && ! $pengguna->hasRole($data['role'])) {
            throw ValidationException::withMessages([
                'role' => 'Peran akun sendiri tidak bisa diubah supaya tidak terkunci keluar.',
            ]);
        }

        $oldRole = $pengguna->roles->first()?->name ?? '-';
        $oldOutlet = $pengguna->outlet?->name ?? '-';

        $pengguna->update(['outlet_id' => $data['outlet_id'] ?? null]);
        $pengguna->syncRoles([$data['role']]);

        $newOutlet = $pengguna->fresh()->outlet?->name ?? '-';

        ActivityLogger::log(
            $request->user(),
            ActivityLog::ACTION_PENGGUNA_DIUBAH,
            'Pengguna '.$pengguna->name.' diubah: peran '.$oldRole.' menjadi '.$data['role'].', outlet '.$oldOutlet.' menjadi '.$newOutlet.'.',
            $pengguna,
        );

        return redirect()->route('pengguna.index')->with('success', 'Pengguna diperbarui.');
    }

    public function destroy(Request $request, User $pengguna): RedirectResponse
    {
        if ($pengguna->id === $request->user()->id) {
            throw ValidationException::withMessages([
                'pengguna' => 'Akun sendiri tidak bisa dihapus.',
            ]);
        }

        $name = $pengguna->name;
        $pengguna->delete();

        ActivityLogger::log(
            $request->user(),
            ActivityLog::ACTION_PENGGUNA_DIHAPUS,
            'Pengguna '.$name.' dihapus.',
        );

        return redirect()->route('pengguna.index')->with('success', 'Pengguna dihapus.');
    }
}
