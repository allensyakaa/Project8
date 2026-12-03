<?php

namespace App\Http\Controllers;

use App\Models\Customer;
use App\Models\Order;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

/**
 * Data pelanggan untuk kasir dan pemilik. Pelanggan telepon tanpa akun juga dicatat di sini.
 * Hanya pemilik yang boleh menetapkan status langganan (harga langganan dan bon).
 */
class PelangganController extends Controller
{
    public function index(Request $request)
    {
        $pelanggan = Customer::withCount('orders')
            ->when($request->query('q'), fn ($q, $kata) => $q->where(function ($w) use ($kata) {
                $w->where('nama', 'like', "%{$kata}%")->orWhere('telepon', 'like', "%{$kata}%");
            }))
            ->orderBy('nama')->get();

        return view('staf.pelanggan.index', ['pelanggan' => $pelanggan]);
    }

    public function create()
    {
        return view('staf.pelanggan.form', ['customer' => new Customer(['wilayah' => 'dalam_kota'])]);
    }

    public function store(Request $request)
    {
        $data = $this->validated($request);
        $data['is_langganan'] = $request->user()->isOwner() && $request->boolean('is_langganan');
        $customer = Customer::create($data);

        return redirect()->route('staf.pelanggan.show', $customer)->with('success', 'Pelanggan ditambahkan.');
    }

    public function show(Customer $customer)
    {
        return view('staf.pelanggan.show', [
            'customer' => $customer,
            'orders' => $customer->orders()->latest()->get(),
            'saldoBon' => $customer->saldoBon(),
        ]);
    }

    public function edit(Customer $customer)
    {
        return view('staf.pelanggan.form', ['customer' => $customer]);
    }

    public function update(Request $request, Customer $customer)
    {
        $data = $this->validated($request);
        if ($request->user()->isOwner()) {
            $data['is_langganan'] = $request->boolean('is_langganan');
        }
        $customer->update($data);

        return redirect()->route('staf.pelanggan.show', $customer)->with('success', 'Data pelanggan diperbarui.');
    }

    public function toggleLangganan(Customer $customer)
    {
        $customer->is_langganan = ! $customer->is_langganan;
        $customer->save();

        return back()->with('success', $customer->is_langganan ? 'Pelanggan dijadikan langganan.' : 'Status langganan dicabut.');
    }

    private function validated(Request $request): array
    {
        return $request->validate([
            'nama' => ['required', 'string', 'max:255'],
            'telepon' => ['nullable', 'string', 'max:30'],
            'alamat' => ['nullable', 'string', 'max:500'],
            'wilayah' => ['required', Rule::in(array_keys(Order::WILAYAH))],
            'kota' => ['nullable', 'string', 'max:100'],
        ]);
    }
}
