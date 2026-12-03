<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Pelanggan dipisah dari akun login.
 * Alasannya: banyak pelanggan (terutama luar kota) memesan lewat telepon dan tidak punya akun,
 * tetapi pesanan, nota, dan bon mereka tetap harus tercatat (Bab 2, Tahap 1 dan 6).
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('customers', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->nullable()->unique()->constrained()->nullOnDelete();
            $table->string('nama');
            $table->string('telepon', 30)->nullable();
            $table->text('alamat')->nullable();
            $table->string('wilayah', 20)->default('dalam_kota'); // dalam_kota | luar_kota
            $table->string('kota', 100)->nullable();              // mis. Dumai
            $table->boolean('is_langganan')->default(false);
            $table->timestamps();
        });

        // Pelanggan lama yang sudah punya akun dipindahkan ke tabel customers
        $now = now();
        foreach (DB::table('users')->where('role', 'pelanggan')->get() as $user) {
            DB::table('customers')->insert([
                'user_id' => $user->id,
                'nama' => $user->name,
                'is_langganan' => (bool) ($user->is_langganan ?? false),
                'created_at' => $now,
                'updated_at' => $now,
            ]);
        }

        Schema::table('users', function (Blueprint $table) {
            $table->dropColumn('is_langganan');
        });
    }

    public function down(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->boolean('is_langganan')->default(false);
        });
        Schema::dropIfExists('customers');
    }
};
