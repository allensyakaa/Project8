<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Pesanan lama hanya bisa 1 barang dan tidak punya nota, pembayaran, bon, atau alur gudang/sopir.
 * Tabel orders dibangun ulang (data pesanan lama tidak ikut dipindahkan).
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::dropIfExists('orders');

        Schema::create('orders', function (Blueprint $table) {
            $table->id();
            $table->string('nomor_nota', 30)->unique();
            $table->foreignId('customer_id')->constrained()->restrictOnDelete();
            $table->foreignId('dibuat_oleh')->nullable()->constrained('users')->nullOnDelete();
            $table->foreignId('sopir_id')->nullable()->constrained('users')->nullOnDelete();

            $table->string('sumber', 30)->default('toko');          // toko | telepon_pemilik | telepon_pelanggan | aplikasi
            $table->string('wilayah', 20)->default('dalam_kota');   // dalam_kota | luar_kota
            $table->text('alamat');
            $table->text('catatan')->nullable();                    // ciri barang / pesan tambahan
            $table->string('foto_ciri')->nullable();                // foto barang yang dimaksud pelanggan

            $table->string('metode_pembayaran', 30)->default('tunai'); // tunai | transfer_bank | e_wallet | bon
            $table->string('bukti_pembayaran')->nullable();
            $table->string('status', 30)->default('menunggu_konfirmasi')->index();
            $table->unsignedBigInteger('total_harga')->default(0);
            $table->unsignedBigInteger('total_dibayar')->default(0);
            $table->string('status_bayar', 20)->default('belum_lunas'); // belum_lunas | dibayar_sebagian | lunas
            $table->date('jatuh_tempo')->nullable();                // batas bon (default 30 hari)

            $table->date('perkiraan_antar')->nullable();
            $table->timestamp('dikonfirmasi_at')->nullable();
            $table->timestamp('disiapkan_at')->nullable();
            $table->timestamp('dimuat_at')->nullable();
            $table->timestamp('diantar_at')->nullable();
            $table->timestamp('diterima_at')->nullable();

            $table->string('penerima')->nullable();
            $table->boolean('dikonfirmasi_oleh_pelanggan')->default(false);
            $table->string('bukti_terima')->nullable();
            $table->boolean('ada_selisih')->default(false);
            $table->text('catatan_selisih')->nullable();
            $table->timestamps();
        });

        Schema::create('order_items', function (Blueprint $table) {
            $table->id();
            $table->foreignId('order_id')->constrained()->cascadeOnDelete();
            $table->foreignId('product_id')->constrained()->restrictOnDelete();
            $table->string('nama_barang');                          // salinan nama + varian saat dipesan
            $table->string('satuan', 30);
            $table->decimal('jumlah', 12, 2);
            $table->unsignedInteger('harga_satuan');
            $table->unsignedInteger('harga_modal')->default(0);     // salinan, hanya untuk laporan pemilik
            $table->unsignedBigInteger('subtotal');
            $table->string('ukuran_potong', 150)->nullable();
            $table->boolean('dicek')->default(false);               // dicentang petugas gudang sebelum dimuat
            $table->timestamps();
        });

        Schema::create('payments', function (Blueprint $table) {
            $table->id();
            $table->foreignId('order_id')->constrained()->cascadeOnDelete();
            $table->unsignedBigInteger('jumlah');
            $table->string('metode', 30);
            $table->date('tanggal');
            $table->string('bukti')->nullable();
            $table->string('catatan')->nullable();
            $table->foreignId('dicatat_oleh')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
        });

        Schema::create('stock_movements', function (Blueprint $table) {
            $table->id();
            $table->foreignId('product_id')->constrained()->cascadeOnDelete();
            $table->string('tipe', 20);                             // penjualan | pembatalan | pembelian | penyesuaian
            $table->decimal('jumlah', 12, 2);                       // bertanda: minus = keluar
            $table->decimal('stok_setelah', 12, 2);
            $table->foreignId('order_id')->nullable()->constrained()->nullOnDelete();
            $table->foreignId('user_id')->nullable()->constrained()->nullOnDelete();
            $table->string('catatan')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('stock_movements');
        Schema::dropIfExists('payments');
        Schema::dropIfExists('order_items');
        Schema::dropIfExists('orders');
    }
};
