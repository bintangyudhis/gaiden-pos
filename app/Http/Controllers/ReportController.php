<?php

namespace App\Http\Controllers;

use App\Models\Outlet;
use App\Models\User;
use App\Services\ReportService;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class ReportController extends Controller
{
    public function __construct(private ReportService $reports) {}

    public function index(Request $request): Response
    {
        $filters = $this->validatedFilters($request);

        return Inertia::render('Laporan/Index', [
            'filters' => $filters,
            'summary' => $this->reports->summary($filters),
            'per_hari' => $this->reports->byDay($filters),
            'per_produk' => $this->reports->byProduct($filters),
            'per_kategori' => $this->reports->byCategory($filters),
            'per_kasir' => $this->reports->byCashier($filters),
            'per_metode_bayar' => $this->reports->byPaymentMethod($filters),
            'per_outlet' => $this->reports->byOutlet($filters),
            'sales' => $this->reports->salesList($filters),
            'outlets' => Outlet::orderBy('name')->get(['id', 'name']),
            'cashiers' => User::role(['owner', 'admin', 'kasir'])
                ->orderBy('name')->get(['id', 'name']),
        ]);
    }

    /**
     * Filter laporan, divalidasi di batas request sebelum dipakai query.
     * Bawaan: dari awal bulan ini sampai hari ini.
     */
    public function validatedFilters(Request $request): array
    {
        $data = $request->validate([
            'dari' => ['nullable', 'date_format:Y-m-d'],
            'sampai' => ['nullable', 'date_format:Y-m-d', 'after_or_equal:dari'],
            'outlet_id' => ['nullable', 'integer', 'exists:outlets,id'],
            'user_id' => ['nullable', 'integer', 'exists:users,id'],
        ]);

        return [
            'dari' => $data['dari'] ?? now()->startOfMonth()->toDateString(),
            'sampai' => $data['sampai'] ?? now()->toDateString(),
            'outlet_id' => $data['outlet_id'] ?? null,
            'user_id' => $data['user_id'] ?? null,
        ];
    }
}
