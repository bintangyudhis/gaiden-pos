<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Models\Sale;
use App\Services\SaleService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class SaleController extends Controller
{
    public function __construct(private SaleService $sales) {}

    public function index(Request $request): JsonResponse
    {
        $sales = Sale::with(['outlet:id,name', 'customer:id,name'])
            ->when($request->input('outlet_id'), fn ($q, $id) => $q->where('outlet_id', $id))
            ->when($request->input('status'), fn ($q, $status) => $q->where('status', $status))
            ->when($request->input('search'), fn ($q, $term) => $q->where('invoice_number', 'like', "%{$term}%"))
            ->orderByDesc('created_at')
            ->paginate(min((int) $request->input('per_page', 15), 100));

        return response()->json($sales);
    }

    public function show(Sale $sale): JsonResponse
    {
        return response()->json($sale->load(['outlet', 'customer', 'items', 'payments']));
    }

    public function store(Request $request): JsonResponse
    {
        $data = $request->validate([
            'outlet_id' => ['required', 'exists:outlets,id'],
            'customer_id' => ['nullable', 'exists:customers,id'],
            'items' => ['required', 'array', 'min:1'],
            'items.*.product_id' => ['required', 'exists:products,id'],
            'items.*.qty' => ['required', 'integer', 'min:1'],
            'items.*.discount' => ['nullable', 'numeric', 'min:0'],
            'global_discount_percent' => ['nullable', 'numeric', 'min:0', 'max:100'],
            'promo_code' => ['nullable', 'string', 'max:20'],
            'points_redeemed' => ['nullable', 'integer', 'min:0'],
            'tax_mode' => ['nullable', 'string', 'in:exclusive,inclusive'],
            'tax_enabled' => ['nullable', 'boolean'],
            'notes' => ['nullable', 'string', 'max:500'],
            'payments' => ['required', 'array', 'min:1'],
            'payments.*.method' => ['required', 'string', 'in:'.implode(',', Sale::PAYMENT_METHODS)],
            'payments.*.amount' => ['required', 'numeric', 'min:0'],
            'payments.*.reference' => ['nullable', 'string', 'max:100'],
        ]);

        $sale = $this->sales->checkout($request->user()->id, $data);

        return response()->json($sale->load(['items', 'payments']), 201);
    }
}
