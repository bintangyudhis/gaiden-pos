<?php

namespace App\Http\Controllers;

use App\Models\Outlet;
use App\Models\Warehouse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Inertia\Inertia;
use Inertia\Response;

class WarehouseController extends Controller
{
    public function index(Request $request): Response
    {
        $warehouses = Warehouse::with(['outlet:id,name', 'products:id'])
            ->when($request->input('search'), fn ($q, $term) => $q->where('name', 'like', "%{$term}%"))
            ->orderBy('name')
            ->paginate(15)
            ->withQueryString();

        return Inertia::render('MasterData/Warehouse/Index', [
            'warehouses' => $warehouses,
            'outlets' => Outlet::orderBy('name')->get(['id', 'name']),
            'filters' => ['search' => $request->input('search')],
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'outlet_id' => ['nullable', 'exists:outlets,id'],
            'name' => ['required', 'string', 'max:150'],
            'code' => ['required', 'string', 'max:20', 'unique:warehouses,code'],
            'address' => ['nullable', 'string'],
            'is_active' => ['boolean'],
        ]);

        Warehouse::create($data);

        return redirect()->route('gudang.index')->with('success', 'Gudang ditambahkan.');
    }

    public function update(Request $request, Warehouse $gudang): RedirectResponse
    {
        $data = $request->validate([
            'outlet_id' => ['nullable', 'exists:outlets,id'],
            'name' => ['required', 'string', 'max:150'],
            'code' => ['required', 'string', 'max:20', Rule::unique('warehouses', 'code')->ignore($gudang->id)],
            'address' => ['nullable', 'string'],
            'is_active' => ['boolean'],
        ]);

        $gudang->update($data);

        return redirect()->route('gudang.index')->with('success', 'Gudang diperbarui.');
    }

    public function destroy(Warehouse $gudang): RedirectResponse
    {
        $gudang->delete();

        return redirect()->route('gudang.index')->with('success', 'Gudang dihapus.');
    }
}
