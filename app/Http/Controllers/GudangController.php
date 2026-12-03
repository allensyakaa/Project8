<?php

namespace App\Http\Controllers;

use App\Models\Order;
use App\Models\OrderItem;
use App\Models\Product;
use App\Models\StockCount;
use App\Services\OrderService;
use Illuminate\Http\Request;

/**
 * Tampilan petugas gudang (tablet): F-07 penyiapan dan pencocokan barang, serta hitung stok fisik.
 * Petugas tidak melihat harga atau data pembayaran.
 */
class GudangController extends Controller
{
    public function __construct(private OrderService $layanan)
    {
    }

    public function show(Order $order)
    {
        abort_unless(in_array($order->status, ['menunggu_disiapkan', 'disiapkan', 'dimuat'], true), 404);

        return view('gudang.show', [
            'order' => $order->load(['customer', 'items']),
        ]);
    }

    public function siap(Order $order)
    {
        $this->layanan->selesaiDisiapkan($order);

        return back()->with('success', 'Barang selesai disiapkan. Sekarang cocokkan dengan nota.');
    }

    public function cek(OrderItem $item)
    {
        $this->layanan->toggleCek($item);

        return back();
    }

    public function muat(Order $order)
    {
        $this->layanan->muat($order);

        return redirect()->route('gudang.dashboard')->with('success', 'Pesanan '.$order->nomor_nota.' sudah dimuat. Sopir bisa mengantar.');
    }

    public function stok()
    {
        return view('gudang.stok', [
            'products' => Product::aktif()->orderBy('jenis')->orderBy('name')->get(),
        ]);
    }

    // ID-B6: petugas memasukkan hasil hitung fisik; selisih ditinjau pemilik
    public function simpanStok(Request $request)
    {
        $request->validate([
            'fisik' => ['required', 'array'],
            'fisik.*' => ['nullable', 'numeric', 'min:0'],
        ]);

        $dihitung = 0;
        $selisih = 0;
        foreach ($request->input('fisik', []) as $id => $nilai) {
            if ($nilai === null || $nilai === '') {
                continue;
            }
            $p = Product::find($id);
            if (! $p) {
                continue;
            }

            $fisik = round((float) $nilai, 2);
            $beda = round($fisik - $p->stok, 2);
            StockCount::create([
                'product_id' => $p->id,
                'stok_catatan' => $p->stok,
                'stok_fisik' => $fisik,
                'selisih' => $beda,
                'dihitung_oleh' => $request->user()->id,
                'status' => abs($beda) < 0.005 ? 'sesuai' : 'menunggu',
            ]);

            $dihitung++;
            if (abs($beda) >= 0.005) {
                $selisih++;
            }
        }

        if ($dihitung === 0) {
            return back()->with('error', 'Isi minimal satu hasil hitungan.');
        }

        return back()->with('success', "{$dihitung} barang dihitung, {$selisih} berbeda dengan catatan dan dikirim ke pemilik.");
    }
}
