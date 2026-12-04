<?php

namespace App\Http\Controllers;

use App\Models\Customer;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class CustomerController extends Controller
{
    public function index(Request $request): Response
    {
        $customers = Customer::search($request->input('search'))
            ->orderBy('name')
            ->paginate(15)
            ->withQueryString();

        return Inertia::render('MasterData/Customer/Index', [
            'customers' => $customers,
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
            'is_member' => ['boolean'],
            'points' => ['integer', 'min:0'],
        ]);

        Customer::create($data);

        return redirect()->route('pelanggan.index')->with('success', 'Pelanggan ditambahkan.');
    }

    public function update(Request $request, Customer $pelanggan): RedirectResponse
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:150'],
            'phone' => ['nullable', 'string', 'max:20'],
            'email' => ['nullable', 'email', 'max:150'],
            'address' => ['nullable', 'string'],
            'is_member' => ['boolean'],
            'points' => ['integer', 'min:0'],
        ]);

        $pelanggan->update($data);

        return redirect()->route('pelanggan.index')->with('success', 'Pelanggan diperbarui.');
    }

    public function destroy(Customer $pelanggan): RedirectResponse
    {
        $pelanggan->delete();

        return redirect()->route('pelanggan.index')->with('success', 'Pelanggan dihapus.');
    }

    public function pointHistory(Customer $pelanggan): Response
    {
        $history = $pelanggan->pointTransactions()
            ->with('sale:id,invoice_number')
            ->paginate(15)
            ->withQueryString();

        return Inertia::render('MasterData/Customer/PointHistory', [
            'customer' => $pelanggan,
            'history' => $history,
        ]);
    }
}
