<?php

namespace App\Http\Controllers;

use App\Models\CartItem;
use App\Models\Product;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class KeranjangController extends Controller
{
    public function index(Request $request)
    {
        $customer = $request->user()->profilPelanggan();
        $items = $customer->cartItems()
            ->whereHas('product', fn ($q) => $q->where('aktif', true))
            ->with('product')->latest()->get();

        return view('pelanggan.keranjang', [
            'customer' => $customer,
            'items' => $items,
            'total' => $items->sum(fn (CartItem $i) => (int) round($i->product->priceFor($customer) * $i->jumlah)),
        ]);
    }

    public function store(Request $request)
    {
        $data = $request->validate([
            'product_id' => ['required', Rule::exists('products', 'id')->where('aktif', true)],
            'jumlah' => ['nullable', 'numeric', 'gt:0'],
        ]);

        $customer = $request->user()->profilPelanggan();
        $item = $customer->cartItems()->firstOrNew(['product_id' => $data['product_id']]);
        $item->jumlah = round(($item->exists ? $item->jumlah : 0) + (float) ($data['jumlah'] ?? 1), 2);
        $item->save();

        return back()->with('success', Product::find($data['product_id'])->label().' dimasukkan ke keranjang.');
    }

    public function update(Request $request, CartItem $item)
    {
        $this->pastikanMilikSaya($request, $item);
        $data = $request->validate(['jumlah' => ['required', 'numeric', 'gt:0']]);
        $item->update(['jumlah' => round((float) $data['jumlah'], 2)]);

        return back()->with('success', 'Jumlah diperbarui.');
    }

    public function destroy(Request $request, CartItem $item)
    {
        $this->pastikanMilikSaya($request, $item);
        $item->delete();

        return back()->with('success', 'Barang dihapus dari keranjang.');
    }

    private function pastikanMilikSaya(Request $request, CartItem $item): void
    {
        abort_unless($item->customer_id === $request->user()->profilPelanggan()->id, 404);
    }
}
