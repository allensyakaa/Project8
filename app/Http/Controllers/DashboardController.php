<?php

namespace App\Http\Controllers;

use App\Models\Order;
use App\Models\Product;
use App\Models\StockCount;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\View\View;

class DashboardController extends Controller
{
    public function pelanggan(Request $request): View
    {
        $customer = $request->user()->profilPelanggan();

        return view('dashboard.pelanggan', [
            'customer' => $customer,
            'pesananAktif' => $customer->orders()->whereNotIn('status', ['diterima', 'dibatalkan'])->latest()->get(),
            'riwayat' => $customer->orders()->whereIn('status', ['diterima', 'dibatalkan'])->latest()->take(5)->get(),
            'saldoBon' => $customer->saldoBon(),
        ]);
    }

    public function kasir(): View
    {
        return view('dashboard.kasir', [
            'menungguKonfirmasi' => Order::where('status', 'menunggu_konfirmasi')->count(),
            'pesananHariIni' => Order::whereDate('created_at', today())->count(),
            'notaBelumLunas' => Order::berlaku()->belumLunas()->count(),
            'barangKosong' => Product::aktif()->where('stok', '<=', 0)->count(),
            'barangTerbatas' => Product::aktif()->where('stok', '>', 0)->whereColumn('stok', '<=', 'stok_minimum')->count(),
            'perluKonfirmasi' => Order::with('customer')->where('status', 'menunggu_konfirmasi')->oldest()->take(10)->get(),
            'terbaru' => Order::with('customer')->latest()->take(8)->get(),
        ]);
    }

    public function owner(): View
    {
        $penjualan = fn ($tanggal) => Order::berlaku()
            ->whereYear('created_at', $tanggal->year)
            ->whereMonth('created_at', $tanggal->month)
            ->sum('total_harga');

        return view('dashboard.owner', [
            'dalamKota' => Order::where('status', '!=', 'dibatalkan')->where('wilayah', 'dalam_kota')->count(),
            'luarKota' => Order::where('status', '!=', 'dibatalkan')->where('wilayah', 'luar_kota')->count(),
            'menungguKonfirmasi' => Order::where('status', 'menunggu_konfirmasi')->count(),
            'penjualanBulanIni' => $penjualan(now()),
            'penjualanBulanLalu' => $penjualan(now()->subMonthNoOverflow()),
            'totalBon' => (int) Order::berlaku()->belumLunas()->selectRaw('COALESCE(SUM(total_harga - total_dibayar), 0) as saldo')->value('saldo'),
            'barangMenipis' => Product::aktif()->whereColumn('stok', '<=', 'stok_minimum')->count(),
            'selisihMenunggu' => StockCount::where('status', 'menunggu')->count(),
            'productCount' => Product::count(),
            'kasirCount' => User::where('role', User::ROLE_KASIR)->count(),
            'pelangganCount' => User::where('role', User::ROLE_PELANGGAN)->count(),
            'perluKonfirmasi' => Order::with('customer')->where('status', 'menunggu_konfirmasi')->oldest()->take(10)->get(),
        ]);
    }

    public function gudang(): View
    {
        return view('dashboard.gudang', [
            'perluDisiapkan' => Order::with('customer')->withCount('items')->where('status', 'menunggu_disiapkan')->oldest('dikonfirmasi_at')->get(),
            'perluDicek' => Order::with('customer')->withCount('items')->where('status', 'disiapkan')->oldest('disiapkan_at')->get(),
            'siapAntar' => Order::with('customer')->where('status', 'dimuat')->count(),
        ]);
    }

    public function sopir(Request $request): View
    {
        return view('dashboard.sopir', [
            'siapAntar' => Order::with('customer')->where('status', 'dimuat')->oldest('dimuat_at')->get(),
            'sedangDiantar' => Order::with('customer')->where('status', 'diantar')->where('sopir_id', $request->user()->id)->oldest('diantar_at')->get(),
            'selesaiHariIni' => Order::where('sopir_id', $request->user()->id)->whereDate('diterima_at', today())->count(),
        ]);
    }
}
