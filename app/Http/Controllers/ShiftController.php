<?php

namespace App\Http\Controllers;

use App\Models\Outlet;
use App\Models\Shift;
use App\Services\ShiftService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class ShiftController extends Controller
{
    public function __construct(private ShiftService $shifts) {}

    public function index(Request $request): Response
    {
        $user = $request->user();

        $shifts = Shift::with(['user:id,name', 'outlet:id,name'])
            ->when(! $user->hasRole('owner') && ! $user->hasRole('admin'),
                fn ($q) => $q->where('user_id', $user->id))
            ->when($request->input('outlet_id'), fn ($q, $id) => $q->where('outlet_id', $id))
            ->when($request->input('status'), fn ($q, $status) => $q->where('status', $status))
            ->orderByDesc('opened_at')
            ->paginate(15)
            ->withQueryString();

        return Inertia::render('Shift/Index', [
            'shifts' => $shifts,
            'currentShift' => $this->shifts->currentShift($user->id)?->load('outlet:id,name'),
            'outlets' => Outlet::where('is_active', true)->orderBy('name')->get(['id', 'name', 'code']),
            'filters' => [
                'outlet_id' => $request->input('outlet_id'),
                'status' => $request->input('status'),
            ],
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'outlet_id' => ['required', 'exists:outlets,id'],
            'opening_cash' => ['required', 'numeric', 'min:0'],
            'notes' => ['nullable', 'string', 'max:500'],
        ]);

        $this->shifts->openShift(
            $request->user()->id,
            (int) $data['outlet_id'],
            (float) $data['opening_cash'],
            $data['notes'] ?? null,
        );

        return redirect()->route('shift.index')->with('success', 'Shift dibuka. Kasir siap melayani.');
    }

    public function close(Request $request, Shift $shift): RedirectResponse
    {
        $user = $request->user();

        if ($shift->user_id !== $user->id && ! $user->hasRole('owner')) {
            abort(403);
        }

        $data = $request->validate([
            'closing_cash' => ['required', 'numeric', 'min:0'],
            'notes' => ['nullable', 'string', 'max:500'],
        ]);

        $closed = $this->shifts->closeShift($shift, (float) $data['closing_cash'], $data['notes'] ?? null);

        $selisih = number_format((float) $closed->difference, 0, ',', '.');

        return redirect()->route('shift.index')
            ->with('success', 'Shift ditutup. Selisih kas Rp'.$selisih.'.');
    }
}
