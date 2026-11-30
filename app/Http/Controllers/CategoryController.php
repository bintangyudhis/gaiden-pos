<?php

namespace App\Http\Controllers;

use App\Models\Category;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Inertia\Inertia;
use Inertia\Response;

class CategoryController extends Controller
{
    public function index(Request $request): Response
    {
        $categories = Category::withCount('products')
            ->when($request->input('search'), fn ($q, $term) => $q->where('name', 'like', "%{$term}%"))
            ->orderBy('name')
            ->paginate(15)
            ->withQueryString();

        return Inertia::render('MasterData/Category/Index', [
            'categories' => $categories,
            'filters' => ['search' => $request->input('search')],
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:100', 'unique:categories,name'],
            'description' => ['nullable', 'string'],
            'is_active' => ['boolean'],
        ]);

        Category::create($data);

        return redirect()->route('kategori.index')->with('success', 'Kategori ditambahkan.');
    }

    public function update(Request $request, Category $kategori): RedirectResponse
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:100', Rule::unique('categories', 'name')->ignore($kategori->id)],
            'description' => ['nullable', 'string'],
            'is_active' => ['boolean'],
        ]);

        $kategori->update($data);

        return redirect()->route('kategori.index')->with('success', 'Kategori diperbarui.');
    }

    public function destroy(Category $kategori): RedirectResponse
    {
        if ($kategori->products()->exists()) {
            return redirect()->route('kategori.index')
                ->with('error', 'Kategori masih dipakai produk, tidak bisa dihapus.');
        }

        $kategori->delete();

        return redirect()->route('kategori.index')->with('success', 'Kategori dihapus.');
    }
}
