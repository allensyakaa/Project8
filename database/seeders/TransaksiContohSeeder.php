<?php

namespace Database\Seeders;

use App\Models\Customer;
use App\Models\Order;
use App\Models\Product;
use App\Models\User;
use App\Services\OrderService;
use Illuminate\Database\Seeder;

/**
 * Transaksi contoh agar semua alur bisa langsung dicoba: bon, pesanan di gudang, antaran, dan pesanan menunggu konfirmasi.
 * Hanya dijalankan kalau belum ada pesanan.
 */
class TransaksiContohSeeder extends Seeder
{
    public function run(): void
    {
        if (Order::exists()) {
            return;
        }

        $layanan = app(OrderService::class);
        $kasir = User::where('role', User::ROLE_KASIR)->first();
        $sopir = User::where('role', User::ROLE_SOPIR)->first();

        $barang = fn (string $nama, string $warna, string $satuan) => Product::where('name', $nama)
            ->where('warna', $warna)->where('satuan', $satuan)->firstOrFail();

        $dumai = Customer::where('nama', 'Toko Bangunan Dumai')->firstOrFail();
        $budi = Customer::where('nama', 'Pak Budi')->firstOrFail();
        $andi = User::where('email', 'pelanggan@example.com')->firstOrFail()->customer;

        // 1. Nota lama pelanggan Dumai, sudah diterima tetapi belum dibayar dan lewat jatuh tempo
        $lama = $layanan->buat($dumai, [
            'sumber' => 'telepon_pemilik', 'wilayah' => 'luar_kota', 'alamat' => $dumai->alamat,
            'catatan' => 'Ditawarkan saat pemilik ke Dumai', 'metode_pembayaran' => 'bon',
        ], [
            ['product_id' => $barang('Kusen 3 inci', 'Silver', 'batang')->id, 'jumlah' => 10],
            ['product_id' => $barang('Rel Jendela Geser', 'Silver', 'batang')->id, 'jumlah' => 6],
        ], $kasir, true);
        $layanan->konfirmasi($lama, null, $kasir);
        $layanan->selesaiDisiapkan($lama->refresh());
        foreach ($lama->items as $item) {
            $layanan->toggleCek($item->refresh());
        }
        $layanan->muat($lama->refresh());
        $layanan->mulaiAntar($lama->refresh(), $sopir);
        $layanan->terima($lama->refresh(), ['penerima' => 'Pak Haji'], 'sopir');
        $lama->update(['created_at' => now()->subDays(40), 'jatuh_tempo' => now()->subDays(10)->toDateString()]);

        // 2. Pesanan Dumai yang baru: bon lama belum dibayar, nota baru dibayar sebagian, sudah dimuat (menunggu sopir)
        $baru = $layanan->buat($dumai, [
            'sumber' => 'telepon_pelanggan', 'wilayah' => 'luar_kota', 'alamat' => $dumai->alamat,
            'metode_pembayaran' => 'bon',
        ], [
            ['product_id' => $barang('Hollow 4x4', 'Silver', 'batang')->id, 'jumlah' => 20, 'ukuran_potong' => '10 batang dipotong 3 m'],
        ], $kasir, true);
        $layanan->konfirmasi($baru, now()->addDay()->toDateString(), $kasir);
        $layanan->catatPembayaran($baru->refresh(), 500000, ['metode' => 'transfer_bank', 'tanggal' => now()->toDateString()], $kasir);
        $layanan->selesaiDisiapkan($baru->refresh());
        foreach ($baru->items as $item) {
            $layanan->toggleCek($item->refresh());
        }
        $layanan->muat($baru->refresh());

        // 3. Pak Budi datang ke toko, bayar tunai lunas, barang menunggu disiapkan di gudang
        $toko = $layanan->buat($budi, [
            'sumber' => 'toko', 'wilayah' => 'dalam_kota', 'alamat' => $budi->alamat,
            'metode_pembayaran' => 'tunai',
        ], [
            ['product_id' => $barang('Hollow 2x4', 'Silver', 'batang')->id, 'jumlah' => 8],
            ['product_id' => $barang('Plat Strip', 'Silver', 'potongan')->id, 'jumlah' => 12],
        ], $kasir, true);
        $layanan->konfirmasi($toko, null, $kasir);
        $layanan->catatPembayaran($toko->refresh(), $toko->total_harga, ['metode' => 'tunai', 'tanggal' => now()->toDateString()], $kasir);

        // 4. Pesanan dari aplikasi pelanggan, menunggu konfirmasi kasir
        $layanan->buat($andi, [
            'sumber' => 'aplikasi', 'wilayah' => 'dalam_kota', 'alamat' => $andi->alamat,
            'catatan' => 'Yang untuk jendela geser', 'metode_pembayaran' => 'tunai',
        ], [
            ['product_id' => $barang('Rel Jendela Geser', 'Hitam', 'batang')->id, 'jumlah' => 2],
        ], $andi->user, false);
    }
}
