<?php

namespace App\Http\Controllers;

use App\Models\Product;
use Illuminate\Http\Request;

class KatalogController extends Controller
{
    // F-01: katalog barang bergambar, dicari lewat nama, ciri, atau kegunaan. Pelanggan tidak melihat stok.
    public function pelanggan(Request $request)
    {
        $customer = $request->user()->profilPelanggan();

        return view('pelanggan.katalog', [
            'customer' => $customer,
            'jumlahKeranjang' => $customer->cartItems()->count(),
            'produk' => $this->query($request)->get(),
            'daftarJenis' => Product::aktif()->distinct()->orderBy('jenis')->pluck('jenis'),
        ]);
    }
    // F-03: daftar harga (biasa dan langganan) beserta status ketersediaan untuk kasir/pemilik
    public function harga(Request $request)
    {
        return view('staf.harga', [
            'produk' => $this->query($request)->get(),
            'daftarJenis' => Product::aktif()->distinct()->orderBy('jenis')->pluck('jenis'),
        ]);
    }

    private function query(Request $request)
    {
        return Product::aktif()
            ->cari($request->query('q'))
            ->when($request->query('jenis'), fn ($q, $jenis) => $q->where('jenis', $jenis))
            ->orderBy('jenis')->orderBy('name');
    }
}
