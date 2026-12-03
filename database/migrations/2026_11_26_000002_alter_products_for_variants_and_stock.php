<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * F-01 (varian barang), F-03 (harga & ketersediaan), F-04 (stok), F-09 (harga modal hanya pemilik).
 * Satu baris = satu varian + satuan (mis. "Hollow 4x4 / 1,0 mm / 6 m / Silver / batang").
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('products', function (Blueprint $table) {
            $table->string('tebal', 30)->nullable();
            $table->string('panjang', 30)->nullable();
            $table->string('warna', 30)->nullable();
            $table->text('kegunaan')->nullable();            // kata kunci ciri/kegunaan: "jendela geser, kusen"
            $table->string('foto')->nullable();
            $table->unsignedInteger('harga_modal')->default(0); // hanya terlihat pemilik
            $table->decimal('stok', 12, 2)->default(0);
            $table->decimal('stok_minimum', 12, 2)->default(0);
            $table->timestamp('harga_updated_at')->nullable();
            $table->boolean('aktif')->default(true);
        });
    }

    public function down(): void
    {
        Schema::table('products', function (Blueprint $table) {
            $table->dropColumn([
                'tebal', 'panjang', 'warna', 'kegunaan', 'foto',
                'harga_modal', 'stok', 'stok_minimum', 'harga_updated_at', 'aktif',
            ]);
        });
    }
};
