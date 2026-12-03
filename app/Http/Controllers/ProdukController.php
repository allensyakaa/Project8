<?php

namespace App\Http\Controllers;

use App\Models\Product;
use App\Services\OrderService;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

/**
 * Kelola barang (hanya pemilik): varian, harga umum/langganan, harga modal, stok minimum, foto.
 * Jumlah stok diubah lewat halaman Stok supaya ada riwayatnya.
 */
class ProdukController extends Controller
{
    public function index(Request $request)
    {
        return view('owner.produk.index', [
            'products' => Product::cari($request->query('q'))
                ->when($request->query('jenis'), fn ($q, $j) => $q->where('jenis', $j))
                ->orderBy('jenis')->orderBy('name')->get(),
            'daftarJenis' => Product::distinct()->orderBy('jenis')->pluck('jenis'),
        ]);
    }

    public function create()
    {
        return view('owner.produk.form', ['product' => new Product(['aktif' => true, 'satuan' => 'batang'])]);
    }

    public function store(Request $request, OrderService $layanan)
    {
        $data = $this->validated($request);
        $data['stok'] = $request->validate(['stok' => ['required', 'numeric', 'min:0']])['stok'];
        $data['harga_updated_at'] = now();

        $stokAwal = (float) $data['stok'];
        $data['stok'] = 0;
        $product = Product::create($data);

        // Stok awal dicatat sebagai riwayat supaya saldo stok bisa ditelusuri
        if ($stokAwal > 0) {
            $layanan->mutasiStok($product, $stokAwal, 'penyesuaian', $request->user(), 'Stok awal');
        }

        return redirect()->route('owner.produk.index')->with('success', 'Barang ditambahkan.');
    }

    public function edit(Product $product)
    {
        return view('owner.produk.form', compact('product'));
    }

    public function update(Request $request, Product $product)
    {
        $data = $this->validated($request);

        // Tanggal pembaruan harga hanya berubah kalau harga memang diubah (ID-B2)
        if ((int) $data['price'] !== $product->price
            || (int) $data['price_langganan'] !== $product->price_langganan) {
            $data['harga_updated_at'] = now();
        }

        $product->update($data);

        return redirect()->route('owner.produk.index')->with('success', 'Barang diperbarui.');
    }

    public function destroy(Product $product)
    {
        // order_items.product_id dilindungi foreign key, jadi cek dulu supaya tidak error
        if ($product->items()->exists()) {
            return back()->with('error', 'Barang ini sudah pernah dipesan, tidak bisa dihapus. Nonaktifkan saja agar tidak muncul di katalog.');
        }
        $product->delete();

        return back()->with('success', 'Barang dihapus.');
    }

    private function validated(Request $request): array
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'jenis' => ['required', 'string', 'max:100'],
            'tebal' => ['nullable', 'string', 'max:30'],
            'panjang' => ['nullable', 'string', 'max:30'],
            'warna' => ['nullable', 'string', 'max:30'],
            'satuan' => ['required', Rule::in(Product::SATUAN)],
            'kegunaan' => ['nullable', 'string', 'max:500'],
            'foto' => ['nullable', 'image', 'max:3072'],
            'price' => ['required', 'integer', 'min:0'],            // harga umum
            'price_langganan' => ['required', 'integer', 'min:0'],  // harga langganan
            'harga_modal' => ['required', 'integer', 'min:0'],      // hanya terlihat pemilik
            'stok_minimum' => ['required', 'numeric', 'min:0'],
        ]);

        $data['aktif'] = $request->boolean('aktif');

        if ($request->hasFile('foto')) {
            $data['foto'] = $request->file('foto')->store('barang', 'public');
        } else {
            unset($data['foto']);
        }

        return $data;
    }
}
