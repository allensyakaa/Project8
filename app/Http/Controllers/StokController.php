<?php

namespace App\Http\Controllers;

use App\Models\Product;
use App\Models\StockCount;
use App\Models\StockMovement;
use App\Services\OrderService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

/**
 * F-04 (pemilik): stok, penyesuaian, dan peninjauan selisih hasil hitung gudang.
 */
class StokController extends Controller
{
    public function __construct(private OrderService $layanan)
    {
    }

    public function index(Request $request)
    {
        return view('owner.stok.index', [
            'products' => Product::cari($request->query('q'))->orderBy('jenis')->orderBy('name')->get(),
            'hitungan' => StockCount::with(['product', 'penghitung'])->where('status', 'menunggu')->latest()->get(),
            'riwayat' => StockMovement::with(['product', 'user'])->latest()->take(25)->get(),
        ]);
    }

    public function penyesuaian(Request $request, Product $product)
    {
        $data = $request->validate([
            'jumlah' => ['required', 'numeric', 'not_in:0'],
            'catatan' => ['required', 'string', 'max:255'],
        ], [
            'jumlah.not_in' => 'Jumlah penyesuaian tidak boleh nol.',
        ]);

        $this->layanan->mutasiStok($product, (float) $data['jumlah'], 'penyesuaian', $request->user(), $data['catatan']);

        return back()->with('success', 'Stok '.$product->label().' disesuaikan.');
    }

    // Terapkan selisih hasil hitung gudang ke stok saat ini
    public function terapkan(Request $request, StockCount $count)
    {
        DB::transaction(function () use ($request, $count) {
            $count = StockCount::query()->lockForUpdate()->findOrFail($count->id);
            if ($count->status !== 'menunggu') {
                return;
            }
            $product = Product::query()->lockForUpdate()->findOrFail($count->product_id);
            $this->layanan->mutasiStok($product, (float) $count->selisih, 'penyesuaian', $request->user(), 'Hasil hitung stok gudang');
            $count->update(['status' => 'diterapkan', 'ditinjau_at' => now()]);
        });

        return back()->with('success', 'Selisih hitungan diterapkan ke stok.');
    }

    public function abaikan(StockCount $count)
    {
        if ($count->status === 'menunggu') {
            $count->update(['status' => 'diabaikan', 'ditinjau_at' => now()]);
        }

        return back()->with('success', 'Selisih hitungan diabaikan.');
    }
}
