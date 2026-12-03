<?php

namespace Database\Seeders;

use App\Models\Product;
use App\Models\Supplier;
use App\Models\User;
use App\Services\OrderService;
use Illuminate\Database\Seeder;

class BarangSeeder extends Seeder
{
    public function run(): void
    {
        $pemilik = User::where('role', User::ROLE_OWNER)->first();
        $layanan = app(OrderService::class);

        // nama, jenis, tebal, panjang, warna, satuan, kegunaan, harga umum, harga langganan, modal, stok awal, stok minimum
        $daftar = [
            ['Hollow 4x4', 'Hollow', '1,0 mm', '6 m', 'Silver', 'batang', 'rangka kanopi, pagar, partisi', 95000, 90000, 78000, 60, 15],
            ['Hollow 4x4', 'Hollow', '1,0 mm', '6 m', 'Hitam', 'batang', 'rangka kanopi, pagar, partisi', 105000, 99000, 86000, 40, 15],
            ['Hollow 4x4', 'Hollow', '1,0 mm', null, 'Silver', 'meter', 'rangka kanopi, pagar, partisi', 17000, 16000, 13000, 120, 30],
            ['Hollow 2x4', 'Hollow', '0,8 mm', '6 m', 'Silver', 'batang', 'rangka plafon, partisi', 68000, 64000, 54000, 80, 20],
            ['Kusen 3 inci', 'Kusen', '1,1 mm', '6 m', 'Silver', 'batang', 'kusen pintu, kusen jendela', 185000, 175000, 150000, 30, 10],
            ['Kusen 3 inci', 'Kusen', '1,1 mm', '6 m', 'Kayu', 'batang', 'kusen pintu, kusen jendela', 215000, 205000, 175000, 18, 10],
            ['Rel Jendela Geser', 'Rel', '1,0 mm', '6 m', 'Silver', 'batang', 'jendela geser, pintu geser', 120000, 115000, 98000, 25, 10],
            ['Rel Jendela Geser', 'Rel', '1,0 mm', '6 m', 'Hitam', 'batang', 'jendela geser, pintu geser', 130000, 124000, 106000, 6, 10],
            ['Siku 3x3', 'Siku', '2,0 mm', '6 m', 'Silver', 'batang', 'rangka, penguat sudut', 110000, 104000, 88000, 0, 8],
            ['Plat Strip', 'Plat', '2,0 mm', '6 m', 'Silver', 'batang', 'list, penguat, braket', 98000, 93000, 80000, 35, 10],
            ['Plat Strip', 'Plat', '2,0 mm', '50 cm', 'Silver', 'potongan', 'list, penguat, braket', 18000, 17000, 14000, 40, 10],
            ['Pipa Bulat 1 inci', 'Pipa', '1,2 mm', '6 m', 'Silver', 'batang', 'handrail, tiang jemuran', 140000, 132000, 112000, 22, 8],
        ];

        foreach ($daftar as [$nama, $jenis, $tebal, $panjang, $warna, $satuan, $kegunaan, $harga, $langganan, $modal, $stok, $min]) {
            $produk = Product::firstOrCreate(
                ['name' => $nama, 'warna' => $warna, 'satuan' => $satuan, 'tebal' => $tebal],
                [
                    'jenis' => $jenis,
                    'panjang' => $panjang,
                    'kegunaan' => $kegunaan,
                    'price' => $harga,
                    'price_langganan' => $langganan,
                    'harga_modal' => $modal,
                    'stok' => 0,
                    'stok_minimum' => $min,
                    'harga_updated_at' => now(),
                    'aktif' => true,
                ]
            );

            if ($produk->wasRecentlyCreated && $stok > 0) {
                $layanan->mutasiStok($produk, (float) $stok, 'penyesuaian', $pemilik, 'Stok awal');
            }
        }

        Supplier::firstOrCreate(['nama' => 'PT Alumindo Pekanbaru'], ['telepon' => '076100001']);
        Supplier::firstOrCreate(['nama' => 'CV Sumber Logam'], ['telepon' => '076100002']);
    }
}
