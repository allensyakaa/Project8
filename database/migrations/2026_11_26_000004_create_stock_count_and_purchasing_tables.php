<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Hasil hitung stok fisik oleh petugas gudang (F-04, ID-B6)
        Schema::create('stock_counts', function (Blueprint $table) {
            $table->id();
            $table->foreignId('product_id')->constrained()->cascadeOnDelete();
            $table->decimal('stok_catatan', 12, 2);
            $table->decimal('stok_fisik', 12, 2);
            $table->decimal('selisih', 12, 2);
            $table->foreignId('dihitung_oleh')->nullable()->constrained('users')->nullOnDelete();
            $table->string('status', 20)->default('menunggu');      // menunggu | diterapkan | diabaikan
            $table->timestamp('ditinjau_at')->nullable();
            $table->timestamps();
        });

        // Pemasok dan pesan ulang (F-04, ID-B8)
        Schema::create('suppliers', function (Blueprint $table) {
            $table->id();
            $table->string('nama');
            $table->string('telepon', 30)->nullable();
            $table->string('catatan')->nullable();
            $table->timestamps();
        });

        Schema::create('purchase_orders', function (Blueprint $table) {
            $table->id();
            $table->foreignId('supplier_id')->constrained()->restrictOnDelete();
            $table->string('status', 20)->default('dipesan');       // dipesan | diterima | dibatalkan
            $table->date('tanggal_pesan');
            $table->date('tanggal_terima')->nullable();
            $table->string('catatan')->nullable();
            $table->foreignId('dibuat_oleh')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
        });

        Schema::create('purchase_order_items', function (Blueprint $table) {
            $table->id();
            $table->foreignId('purchase_order_id')->constrained()->cascadeOnDelete();
            $table->foreignId('product_id')->constrained()->restrictOnDelete();
            $table->decimal('jumlah_pesan', 12, 2);
            $table->decimal('jumlah_diterima', 12, 2)->default(0);
            $table->boolean('tersedia')->default(true);             // false = kosong di pemasok
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('purchase_order_items');
        Schema::dropIfExists('purchase_orders');
        Schema::dropIfExists('suppliers');
        Schema::dropIfExists('stock_counts');
    }
};
