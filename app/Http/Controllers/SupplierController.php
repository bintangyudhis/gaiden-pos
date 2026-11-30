<?php

namespace App\Http\Controllers;

use App\Models\Supplier;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class SupplierController extends Controller
{
    public function index(Request $request): Response
    {
        $suppliers = Supplier::when($request->input('search'), fn ($q, $term) => $q->where('name', 'like', "%{$term}%"))
            ->orderBy('name')
            ->paginate(15)
            ->withQueryString();

        return Inertia::render('MasterData/Supplier/Index', [
            'suppliers' => $suppliers,
            'filters' => ['search' => $request->input('search')],
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:150'],
            'phone' => ['nullable', 'string', 'max:20'],
            'email' => ['nullable', 'email', 'max:150'],
            'address' => ['nullable', 'string'],
        ]);

        Supplier::create($data);

        return redirect()->route('pemasok.index')->with('success', 'Pemasok ditambahkan.');
    }

    public function update(Request $request, Supplier $pemasok): RedirectResponse
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:150'],
            'phone' => ['nullable', 'string', 'max:20'],
            'email' => ['nullable', 'email', 'max:150'],
            'address' => ['nullable', 'string'],
        ]);

        $pemasok->update($data);

        return redirect()->route('pemasok.index')->with('success', 'Pemasok diperbarui.');
    }

    public function destroy(Supplier $pemasok): RedirectResponse
    {
        $pemasok->delete();

        return redirect()->route('pemasok.index')->with('success', 'Pemasok dihapus.');
    }
}
