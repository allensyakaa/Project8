<?php

namespace App\Http\Controllers;

use App\Models\Order;
use App\Models\OrderItem;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;

/**
 * F-10 (pemilik): laporan penjualan dan piutang dari data nota, pembayaran, dan stok.
 */
class LaporanController extends Controller
{
    public function index(Request $request)
    {
        $request->validate([
            'dari' => ['nullable', 'date'],
            'sampai' => ['nullable', 'date', 'after_or_equal:dari'],
        ]);

        $dari = Carbon::parse($request->query('dari') ?: now()->startOfMonth()->toDateString())->startOfDay();
        $sampai = Carbon::parse($request->query('sampai') ?: now()->toDateString())->endOfDay();

        $nota = Order::berlaku()->with('customer')->whereBetween('created_at', [$dari, $sampai])->get();
        $items = OrderItem::whereIn('order_id', $nota->pluck('id'))->get();

        $penjualan = $nota->sum('total_harga');
        $terbayar = $nota->sum('total_dibayar');

        $perHari = $nota->groupBy(fn (Order $o) => $o->created_at->format('Y-m-d'))
            ->map(fn ($g) => ['nota' => $g->count(), 'total' => $g->sum('total_harga')])
            ->sortKeys();

        $perPelanggan = $nota->groupBy('customer_id')->map(fn ($g) => [
            'nama' => $g->first()->customer->nama ?? '-',
            'nota' => $g->count(),
            'total' => $g->sum('total_harga'),
        ])->sortByDesc('total')->take(10);

        $perBarang = $items->groupBy('product_id')->map(fn ($g) => [
            'nama' => $g->first()->nama_barang,
            'satuan' => $g->first()->satuan,
            'jumlah' => $g->sum('jumlah'),
            'omzet' => $g->sum('subtotal'),
            'laba' => $g->sum(fn (OrderItem $i) => $i->subtotal - ($i->harga_modal * $i->jumlah)),
        ])->sortByDesc('omzet')->take(10);

        // Piutang dihitung dari semua nota yang belum lunas, tidak terbatas periode
        $piutang = Order::berlaku()->belumLunas()->with('customer')->get()
            ->groupBy('customer_id')
            ->map(fn ($g) => [
                'customer' => $g->first()->customer,
                'nota' => $g->count(),
                'saldo' => $g->sum(fn (Order $o) => $o->sisa()),
                'terlambat' => $g->filter(fn (Order $o) => $o->terlambat())->count(),
            ])->sortByDesc('saldo')->values();

        return view('owner.laporan', [
            'dari' => $dari,
            'sampai' => $sampai,
            'jumlahNota' => $nota->count(),
            'penjualan' => $penjualan,
            'terbayar' => $terbayar,
            'labaKotor' => $items->sum(fn (OrderItem $i) => $i->subtotal - ($i->harga_modal * $i->jumlah)),
            'perHari' => $perHari,
            'perPelanggan' => $perPelanggan,
            'perBarang' => $perBarang,
            'piutang' => $piutang,
            'totalPiutang' => $piutang->sum('saldo'),
        ]);
    }
}
