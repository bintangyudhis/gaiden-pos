<?php

namespace App\Http\Controllers;

use App\Models\Unit;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Inertia\Inertia;
use Inertia\Response;

class UnitController extends Controller
{
    public function index(Request $request): Response
    {
        $units = Unit::withCount('products')
            ->when($request->input('search'), fn ($q, $term) => $q->where('name', 'like', "%{$term}%"))
            ->orderBy('name')
            ->paginate(15)
            ->withQueryString();

        return Inertia::render('MasterData/Unit/Index', [
            'units' => $units,
            'filters' => ['search' => $request->input('search')],
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:50', 'unique:units,name'],
            'symbol' => ['required', 'string', 'max:10', 'unique:units,symbol'],
            'is_active' => ['boolean'],
        ]);

        Unit::create($data);

        return redirect()->route('satuan.index')->with('success', 'Satuan ditambahkan.');
    }

    public function update(Request $request, Unit $satuan): RedirectResponse
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:50', Rule::unique('units', 'name')->ignore($satuan->id)],
            'symbol' => ['required', 'string', 'max:10', Rule::unique('units', 'symbol')->ignore($satuan->id)],
            'is_active' => ['boolean'],
        ]);

        $satuan->update($data);

        return redirect()->route('satuan.index')->with('success', 'Satuan diperbarui.');
    }

    public function destroy(Unit $satuan): RedirectResponse
    {
        if ($satuan->products()->exists()) {
            return redirect()->route('satuan.index')
                ->with('error', 'Satuan masih dipakai produk, tidak bisa dihapus.');
        }

        $satuan->delete();

        return redirect()->route('satuan.index')->with('success', 'Satuan dihapus.');
    }
}
