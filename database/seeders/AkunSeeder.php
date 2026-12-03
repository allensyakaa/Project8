<?php

namespace Database\Seeders;

use App\Models\Customer;
use App\Models\User;
use Illuminate\Database\Seeder;

class AkunSeeder extends Seeder
{
    /**
     * Akun contoh (password semuanya: password123). Ganti setelah dipakai sungguhan.
     */
    public function run(): void
    {
        $akun = [
            ['Syaifullah (Pemilik)', 'owner@example.com', User::ROLE_OWNER],
            ['Aini (Kasir)', 'kasir@example.com', User::ROLE_KASIR],
            ['Bang Ap (Gudang)', 'gudang@example.com', User::ROLE_GUDANG],
            ['Sopir Toko', 'sopir@example.com', User::ROLE_SOPIR],
            ['Pak Andi (Pelanggan)', 'pelanggan@example.com', User::ROLE_PELANGGAN],
            ['CV Maju Jaya (Langganan)', 'langganan@example.com', User::ROLE_PELANGGAN],
        ];

        foreach ($akun as [$nama, $email, $role]) {
            // forceFill karena 'role' sengaja tidak boleh diisi lewat form (mass assignment)
            $user = User::firstOrNew(['email' => $email]);
            $user->forceFill(['name' => $nama, 'password' => 'password123', 'role' => $role])->save(); // password di-hash oleh cast

            if ($role === User::ROLE_PELANGGAN) {
                $langganan = $email === 'langganan@example.com';
                Customer::updateOrCreate(['user_id' => $user->id], [
                    'nama' => $nama,
                    'telepon' => $langganan ? '081200000002' : '081200000001',
                    'alamat' => $langganan ? 'Jl. Sudirman No. 12, Pekanbaru' : 'Jl. Riau No. 5, Pekanbaru',
                    'wilayah' => 'dalam_kota',
                    'is_langganan' => $langganan,
                ]);
            }
        }

        // Pelanggan telepon tanpa akun
        Customer::firstOrCreate(['nama' => 'Toko Bangunan Dumai'], [
            'telepon' => '081200000003',
            'alamat' => 'Jl. Soekarno-Hatta No. 20, Dumai',
            'wilayah' => 'luar_kota',
            'kota' => 'Dumai',
            'is_langganan' => true,
        ]);
        Customer::firstOrCreate(['nama' => 'Pak Budi'], [
            'telepon' => '081200000004',
            'alamat' => 'Jl. Arifin Ahmad No. 8, Pekanbaru',
            'wilayah' => 'dalam_kota',
            'is_langganan' => false,
        ]);
    }
}
