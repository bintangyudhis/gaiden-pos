<?php

namespace App\Http\Controllers;

use App\Models\Promo;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Inertia\Inertia;
use Inertia\Response;

class PromoController extends Controller
{
    public function index(Request $request): Response
    {
        $promos = Promo::search($request->input('search'))
            ->orderBy('code')
            ->paginate(15)
            ->withQueryString();

        return Inertia::render('MasterData/Promo/Index', [
            'promos' => $promos,
            'filters' => ['search' => $request->input('search')],
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $data = $this->validatePromo($request);

        Promo::create($data);

        return redirect()->route('promo.index')->with('success', 'Promo ditambahkan.');
    }

    public function update(Request $request, Promo $promo): RedirectResponse
    {
        $data = $this->validatePromo($request, $promo);

        $promo->update($data);

        return redirect()->route('promo.index')->with('success', 'Promo diperbarui.');
    }

    public function destroy(Promo $promo): RedirectResponse
    {
        if ($promo->sales()->exists()) {
            return redirect()->route('promo.index')
                ->with('error', 'Promo sudah pernah dipakai transaksi, tidak bisa dihapus. Nonaktifkan saja.');
        }

        $promo->delete();

        return redirect()->route('promo.index')->with('success', 'Promo dihapus.');
    }

    private function validatePromo(Request $request, ?Promo $promo = null): array
    {
        $data = $request->validate([
            'code' => ['required', 'string', 'max:20', 'alpha_num', $promo
                ? Rule::unique('promos', 'code')->ignore($promo->id)
                : 'unique:promos,code'],
            'name' => ['required', 'string', 'max:150'],
            'type' => ['required', 'string', 'in:persen,nominal'],
            'value' => ['required', 'numeric', 'min:0'],
            'min_purchase' => ['nullable', 'numeric', 'min:0'],
            'max_discount' => ['nullable', 'numeric', 'min:0'],
            'starts_at' => ['nullable', 'date'],
            'ends_at' => ['nullable', 'date', 'after_or_equal:starts_at'],
            'usage_limit' => ['nullable', 'integer', 'min:1'],
            'is_active' => ['boolean'],
            'is_member_only' => ['boolean'],
        ]);

        $data['code'] = strtoupper($data['code']);

        if (($data['type'] ?? null) === 'persen' && (float) $data['value'] > 100) {
            throw ValidationException::withMessages(['value' => 'Promo persen maksimal 100.']);
        }

        return $data;
    }
}
