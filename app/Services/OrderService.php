<?php

namespace App\Services;

use App\Models\Customer;
use App\Models\Order;
use App\Models\OrderItem;
use App\Models\Payment;
use App\Models\Product;
use App\Models\StockMovement;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/**
 * Seluruh aturan bisnis pesanan, nota, pembayaran/bon, dan stok ada di sini
 * supaya dipakai sama oleh pelanggan, kasir, pemilik, petugas gudang, dan sopir.
 */
class OrderService
{
    // Batas bon pelanggan lama: sebulan (wawancara OWN1-05)
    public const HARI_JATUH_TEMPO = 30;

    private function gagal(string $pesan): never
    {
        throw ValidationException::withMessages(['aksi' => $pesan]);
    }

    private function rupiah(int|float $angka): string
    {
        return 'Rp '.number_format($angka, 0, ',', '.');
    }

    // ------------------------------------------------------------------
    // F-02: pencatatan pesanan (satu format untuk toko, telepon, dan aplikasi)
    // ------------------------------------------------------------------

    /**
     * @param  array  $data   sumber, wilayah, alamat, catatan, foto_ciri, metode_pembayaran, bukti_pembayaran
     * @param  array  $items  tiap elemen: product_id, jumlah, harga_satuan (opsional, hanya staf), ukuran_potong
     * @param  bool   $staf   true = kasir/pemilik yang mencatat (boleh menyepakati harga, tanpa cek stok di sini)
     */
    public function buat(Customer $customer, array $data, array $items, ?User $pembuat, bool $staf): Order
    {
        return DB::transaction(function () use ($customer, $data, $items, $pembuat, $staf) {
            $produk = Product::whereIn('id', collect($items)->pluck('product_id')->all())
                ->where('aktif', true)->get()->keyBy('id');

            // Pelanggan hanya diberi tahu bisa/tidaknya dipenuhi, tanpa angka stok (F-03, F-09)
            if (! $staf) {
                $diminta = [];
                foreach ($items as $it) {
                    $id = (int) $it['product_id'];
                    $diminta[$id] = ($diminta[$id] ?? 0) + (float) $it['jumlah'];
                }
                foreach ($diminta as $id => $jumlah) {
                    $p = $produk->get($id);
                    if (! $p || $p->stok < $jumlah) {
                        $nama = $p ? $p->label() : 'barang tersebut';
                        $this->gagal("Maaf, {$nama} belum dapat kami penuhi untuk jumlah yang diminta. Silakan hubungi toko.");
                    }
                }
            }

            $order = Order::create([
                'nomor_nota' => $this->nomorBaru(),
                'customer_id' => $customer->id,
                'dibuat_oleh' => $pembuat?->id,
                'sumber' => $data['sumber'],
                'wilayah' => $data['wilayah'],
                'alamat' => $data['alamat'],
                'catatan' => $data['catatan'] ?? null,
                'foto_ciri' => $data['foto_ciri'] ?? null,
                'metode_pembayaran' => $data['metode_pembayaran'],
                'bukti_pembayaran' => $data['bukti_pembayaran'] ?? null,
                'status' => 'menunggu_konfirmasi',
                'jatuh_tempo' => now()->addDays(self::HARI_JATUH_TEMPO)->toDateString(),
            ]);

            $total = 0;
            foreach ($items as $it) {
                $p = $produk->get((int) $it['product_id']);
                if (! $p) {
                    $this->gagal('Ada barang yang sudah tidak tersedia di katalog.');
                }

                $jumlah = round((float) $it['jumlah'], 2);
                // Harga dihitung di server; hanya staf yang boleh menyepakati harga lain
                $harga = ($staf && isset($it['harga_satuan']) && $it['harga_satuan'] !== '')
                    ? (int) $it['harga_satuan']
                    : $p->priceFor($customer);
                $subtotal = (int) round($harga * $jumlah);

                $order->items()->create([
                    'product_id' => $p->id,
                    'nama_barang' => $p->label(),
                    'satuan' => $p->satuan,
                    'jumlah' => $jumlah,
                    'harga_satuan' => $harga,
                    'harga_modal' => $p->harga_modal,
                    'subtotal' => $subtotal,
                    'ukuran_potong' => ($it['ukuran_potong'] ?? null) ?: null,
                ]);
                $total += $subtotal;
            }

            $order->update(['total_harga' => $total]);

            return $order->refresh();
        });
    }

    // Nomor nota otomatis, mis. NA-20261126-0001 (F-05, ID-C1)
    private function nomorBaru(): string
    {
        $awalan = 'NA-'.now()->format('Ymd').'-';
        $terakhir = Order::where('nomor_nota', 'like', $awalan.'%')->max('nomor_nota');
        $urut = $terakhir ? ((int) substr($terakhir, -4)) + 1 : 1;

        return $awalan.str_pad((string) $urut, 4, '0', STR_PAD_LEFT);
    }

    // Konfirmasi: pesanan jadi nota resmi dan stok langsung berkurang (F-04, ID-B5)
    public function konfirmasi(Order $order, ?string $perkiraanAntar = null, ?User $pelaku = null): void
    {
        DB::transaction(function () use ($order, $perkiraanAntar, $pelaku) {
            $order = Order::query()->lockForUpdate()->findOrFail($order->id);

            if ($order->status !== 'menunggu_konfirmasi') {
                $this->gagal('Pesanan ini sudah dikonfirmasi atau dibatalkan.');
            }

            foreach ($order->items()->get() as $item) {
                $p = Product::query()->lockForUpdate()->findOrFail($item->product_id);
                if ($p->stok < $item->jumlah) {
                    $this->gagal("Stok {$p->label()} tidak mencukupi untuk pesanan ini, jadi belum bisa dikonfirmasi. Hubungi pemilik toko.");
                }
                $this->mutasiStok($p, -1 * $item->jumlah, 'penjualan', $pelaku, 'Nota '.$order->nomor_nota, $order);
            }

            $order->update([
                'status' => 'menunggu_disiapkan',
                'dikonfirmasi_at' => now(),
                'perkiraan_antar' => $perkiraanAntar ?: null,
            ]);
        });
    }

    public function batalkan(Order $order, ?User $pelaku = null): void
    {
        DB::transaction(function () use ($order, $pelaku) {
            $order = Order::query()->lockForUpdate()->findOrFail($order->id);

            if (! in_array($order->status, ['menunggu_konfirmasi', 'menunggu_disiapkan'], true)) {
                $this->gagal('Pesanan yang sudah mulai disiapkan tidak dapat dibatalkan.');
            }
            if ($order->total_dibayar > 0) {
                $this->gagal('Nota ini sudah memiliki catatan pembayaran, jadi tidak dapat dibatalkan.');
            }

            // Stok baru berkurang setelah dikonfirmasi, jadi hanya di tahap itu stok dikembalikan
            if ($order->status === 'menunggu_disiapkan') {
                foreach ($order->items()->get() as $item) {
                    $p = Product::query()->lockForUpdate()->findOrFail($item->product_id);
                    $this->mutasiStok($p, (float) $item->jumlah, 'pembatalan', $pelaku, 'Batal nota '.$order->nomor_nota, $order);
                }
            }

            $order->update(['status' => 'dibatalkan']);
        });
    }

    // ------------------------------------------------------------------
    // F-05 / F-06: pembayaran, status nota, dan bon
    // ------------------------------------------------------------------

    public function catatPembayaran(Order $order, int $jumlah, array $info, ?User $pelaku = null): Payment
    {
        return DB::transaction(function () use ($order, $jumlah, $info, $pelaku) {
            $order = Order::query()->lockForUpdate()->findOrFail($order->id);

            if (! in_array($order->status, Order::STATUS_BERLAKU, true)) {
                $this->gagal("Nota {$order->nomor_nota} belum dikonfirmasi, jadi pembayaran belum bisa dicatat.");
            }
            if ($jumlah < 1) {
                $this->gagal('Jumlah pembayaran harus lebih dari nol.');
            }
            if ($jumlah > $order->sisa()) {
                $this->gagal("Jumlah pembayaran melebihi sisa tagihan nota {$order->nomor_nota} ({$this->rupiah($order->sisa())}).");
            }

            $payment = $order->payments()->create([
                'jumlah' => $jumlah,
                'metode' => $info['metode'],
                'tanggal' => $info['tanggal'] ?? now()->toDateString(),
                'bukti' => $info['bukti'] ?? null,
                'catatan' => $info['catatan'] ?? null,
                'dicatat_oleh' => $pelaku?->id,
            ]);

            $dibayar = $order->total_dibayar + $jumlah;
            $order->update([
                'total_dibayar' => $dibayar,
                'status_bayar' => $dibayar >= $order->total_harga ? 'lunas' : 'dibayar_sebagian',
            ]);

            return $payment;
        });
    }

    // ------------------------------------------------------------------
    // F-07: penyiapan dan pencocokan barang (petugas gudang)
    // ------------------------------------------------------------------

    public function selesaiDisiapkan(Order $order): void
    {
        if ($order->status !== 'menunggu_disiapkan') {
            $this->gagal('Pesanan ini tidak sedang menunggu untuk disiapkan.');
        }
        $order->update(['status' => 'disiapkan', 'disiapkan_at' => now()]);
    }

    public function toggleCek(OrderItem $item): void
    {
        if ($item->order->status !== 'disiapkan') {
            $this->gagal('Pencocokan dengan nota dilakukan setelah barang selesai disiapkan.');
        }
        $item->update(['dicek' => ! $item->dicek]);
    }

    public function muat(Order $order): void
    {
        if ($order->status !== 'disiapkan') {
            $this->gagal('Barang harus selesai disiapkan sebelum dimuat.');
        }
        if ($order->items()->where('dicek', false)->exists()) {
            $this->gagal('Cocokkan semua barang dengan nota (centang) sebelum dimuat ke mobil.');
        }
        $order->update(['status' => 'dimuat', 'dimuat_at' => now()]);
    }

    // ------------------------------------------------------------------
    // F-08: pengantaran dan konfirmasi penerimaan
    // ------------------------------------------------------------------

    public function mulaiAntar(Order $order, User $sopir): void
    {
        if ($order->status !== 'dimuat') {
            $this->gagal('Barang belum dimuat ke mobil.');
        }
        $order->update(['status' => 'diantar', 'sopir_id' => $sopir->id, 'diantar_at' => now()]);
    }

    /**
     * @param  string  $via  'sopir' atau 'pelanggan' (siapa yang mengonfirmasi penerimaan)
     */
    public function terima(Order $order, array $data, string $via): void
    {
        if ($order->status !== 'diantar') {
            $this->gagal('Pesanan ini tidak sedang dalam pengantaran.');
        }
        $order->update([
            'status' => 'diterima',
            'diterima_at' => now(),
            'penerima' => $data['penerima'] ?? null,
            'ada_selisih' => (bool) ($data['ada_selisih'] ?? false),
            'catatan_selisih' => $data['catatan_selisih'] ?? null,
            'bukti_terima' => $data['bukti_terima'] ?? null,
            'dikonfirmasi_oleh_pelanggan' => $via === 'pelanggan',
        ]);
    }

    // ID-D7: selisih (kurang/rusak/terlambat) dicatat pada nota terkait
    public function catatSelisih(Order $order, string $catatan, User $pelaku): void
    {
        if (! in_array($order->status, ['diantar', 'diterima'], true)) {
            $this->gagal('Selisih hanya dicatat untuk pesanan yang sedang atau sudah diantar.');
        }
        $baris = '['.now()->format('d/m/Y H:i').' '.$pelaku->name.'] '.$catatan;
        $order->update([
            'ada_selisih' => true,
            'catatan_selisih' => trim(($order->catatan_selisih ? $order->catatan_selisih."\n" : '').$baris),
        ]);
    }

    // ------------------------------------------------------------------
    // F-04: stok. Semua perubahan stok lewat sini supaya selalu ada riwayatnya.
    // ------------------------------------------------------------------

    public function mutasiStok(Product $produk, float $delta, string $tipe, ?User $pelaku = null, ?string $catatan = null, ?Order $order = null): void
    {
        $baru = round($produk->stok + $delta, 2);
        if ($baru < 0) {
            $this->gagal("Stok {$produk->label()} tidak boleh kurang dari nol.");
        }

        $produk->stok = $baru;
        $produk->save();

        StockMovement::create([
            'product_id' => $produk->id,
            'tipe' => $tipe,
            'jumlah' => $delta,
            'stok_setelah' => $baru,
            'order_id' => $order?->id,
            'user_id' => $pelaku?->id,
            'catatan' => $catatan,
        ]);
    }
}
