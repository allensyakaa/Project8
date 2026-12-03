<?php

namespace App\Http\Controllers;

use App\Models\Customer;
use App\Models\Order;
use App\Models\Product;
use App\Models\User;
use App\Services\OrderService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;


/**
 * Dipakai bersama oleh pelanggan (route pelanggan.pesanan.*) dan kasir/pemilik (route staf.pesanan.*).
 */
class PesananController extends Controller
{
    public function __construct(private OrderService $layanan)
    {
    }

    private function prefixRoute(User $user): string
    {
        return $user->isStaf() ? 'staf.pesanan' : 'pelanggan.pesanan';
    }

    // Pelanggan hanya boleh membuka pesanan miliknya sendiri
    private function otorisasi(User $user, Order $order): void
    {
        if ($user->isStaf()) {
            return;
        }
        abort_unless($order->customer && $order->customer->user_id === $user->id, 404);
    }

    public function index(Request $request)
    {
        $user = $request->user();

        if ($user->isStaf()) {
            $orders = Order::with('customer')
                ->when($request->query('status'), fn ($q, $s) => $q->where('status', $s))
                ->when($request->query('sumber'), fn ($q, $s) => $q->where('sumber', $s))
                ->when($request->query('q'), function ($q, $kata) {
                    $q->where(function ($w) use ($kata) {
                        $w->where('nomor_nota', 'like', "%{$kata}%")
                            ->orWhereHas('customer', fn ($c) => $c->where('nama', 'like', "%{$kata}%"));
                    });
                })
                ->latest()->paginate(20)->withQueryString();
        } else {
            $orders = $user->profilPelanggan()->orders()->latest()->get();
        }

        return view('pesanan.index', [
            'orders' => $orders,
            'staf' => $user->isStaf(),
            'rp' => $this->prefixRoute($user),
        ]);
    }

    public function create(Request $request)
    {
        $user = $request->user();
        $staf = $user->isStaf();
        $pelanggan = $staf ? null : $user->profilPelanggan();

        $katalog = Product::aktif()->orderBy('jenis')->orderBy('name')->get()->map(fn (Product $p) => [
            'id' => $p->id,
            'jenis' => $p->jenis,
            'name' => $p->name,
            'tebal' => $p->tebal,
            'panjang' => $p->panjang,
            'warna' => $p->warna,
            'satuan' => $p->satuan,
            'kegunaan' => $p->kegunaan,
            'label' => $p->label(),
            'foto' => $p->foto ? asset('storage/'.$p->foto) : null,
            'harga_biasa' => $p->price,
            'harga_langganan' => $p->price_langganan,
            // Stok sengaja tidak dikirim ke browser
        ])->values();

        return view('pesanan.create', [
            'staf' => $staf,
            'rp' => $this->prefixRoute($user),
            'katalog' => $katalog,
            'pelanggan' => $pelanggan,
            'daftarPelanggan' => $staf
                ? Customer::orderBy('nama')->get()->map(fn (Customer $c) => [
                    'id' => $c->id,
                    'nama' => $c->nama.($c->telepon ? ' ('.$c->telepon.')' : ''),
                    'langganan' => (bool) $c->is_langganan,
                    'wilayah' => $c->wilayah,
                    'alamat' => $c->alamat,
                ])->values()
                : collect(),
            'pelangganDipilih' => old('customer_id', $request->query('pelanggan')),
            'prefill' => $this->prefill($request, $user),
        ]);
    }

    // Isi awal keranjang: dari input sebelumnya (jika validasi gagal), "pesan lagi", atau tombol Pesan di katalog
    private function prefill(Request $request, User $user): array
    {
        $lama = old('items');
        if (is_array($lama)) {
            return collect($lama)->map(fn ($i) => [
                'product_id' => (int) ($i['product_id'] ?? 0),
                'jumlah' => $i['jumlah'] ?? 1,
                'harga_satuan' => $i['harga_satuan'] ?? null,
                'ukuran_potong' => $i['ukuran_potong'] ?? '',
            ])->values()->all();
        }
                if ($request->query('dari') === 'keranjang' && ! $user->isStaf()) {
            $isi = $user->profilPelanggan()->cartItems()
                ->whereHas('product', fn ($q) => $q->where('aktif', true))->get();
            if ($isi->isNotEmpty()) {
                return $isi->map(fn ($i) => [
                    'product_id' => $i->product_id,
                    'jumlah' => $i->jumlah,
                    'harga_satuan' => null,
                    'ukuran_potong' => '',
                ])->values()->all();
            }
        }
        if ($request->query('ulang')) {
            $order = Order::with('items')->find($request->query('ulang'));
            if ($order) {
                $this->otorisasi($user, $order);

                return $order->items->map(fn ($i) => [
                    'product_id' => $i->product_id,
                    'jumlah' => $i->jumlah,
                    'harga_satuan' => null,
                    'ukuran_potong' => $i->ukuran_potong ?? '',
                ])->values()->all();
            }
        }

        if ($request->query('product') && Product::aktif()->whereKey($request->query('product'))->exists()) {
            return [['product_id' => (int) $request->query('product'), 'jumlah' => 1, 'harga_satuan' => null, 'ukuran_potong' => '']];
        }

        return [];
    }

        public function store(Request $request)
    {
        $user = $request->user();
        $staf = $user->isStaf();

        $aturan = [
            'wilayah' => ['required', Rule::in(array_keys(Order::WILAYAH))],
            'alamat' => ['required', 'string', 'max:500'],
            'catatan' => ['nullable', 'string', 'max:1000'],
            'foto_ciri' => ['nullable', 'image', 'max:3072'],
            'metode_pembayaran' => ['required', Rule::in(array_keys(Order::METODE))],
            'bukti_pembayaran' => ['nullable', 'image', 'max:3072'],
            'items' => ['required', 'array', 'min:1'],
            'items.*.product_id' => ['required', 'exists:products,id'],
            'items.*.jumlah' => ['required', 'numeric', 'gt:0'],
            'items.*.harga_satuan' => ['nullable', 'integer', 'min:0'],
            'items.*.ukuran_potong' => ['nullable', 'string', 'max:150'],
        ];
        if ($staf) {
            $aturan += [
                'sumber' => ['required', Rule::in(['toko', 'telepon_pemilik', 'telepon_pelanggan'])],
                'customer_id' => ['nullable', 'exists:customers,id'],
                'nama_baru' => ['required_without:customer_id', 'nullable', 'string', 'max:255'],
                'telepon_baru' => ['nullable', 'string', 'max:30'],
                'perkiraan_antar' => ['nullable', 'date'],
            ];
        }

        $data = $request->validate($aturan, [
            'items.required' => 'Tambahkan minimal satu barang ke pesanan.',
            'items.min' => 'Tambahkan minimal satu barang ke pesanan.',
            'nama_baru.required_without' => 'Pilih pelanggan, atau isi nama untuk pelanggan baru.',
        ]);

        $data['foto_ciri'] = $request->hasFile('foto_ciri') ? $request->file('foto_ciri')->store('ciri', 'public') : null;
        $data['bukti_pembayaran'] = $request->hasFile('bukti_pembayaran') ? $request->file('bukti_pembayaran')->store('bukti', 'public') : null;

        $order = DB::transaction(function () use ($data, $user, $staf) {
            if ($staf) {
                $customer = ! empty($data['customer_id'])
                    ? Customer::findOrFail($data['customer_id'])
                    : Customer::create([
                        'nama' => $data['nama_baru'],
                        'telepon' => $data['telepon_baru'] ?? null,
                        'alamat' => $data['alamat'],
                        'wilayah' => $data['wilayah'],
                    ]);
            } else {
                $customer = $user->profilPelanggan();
                $data['sumber'] = 'aplikasi';
            }

            return $this->layanan->buat($customer, $data, $data['items'], $user, $staf);
        });

        // Barang yang sudah dipesan dikeluarkan dari keranjang pelanggan
        if (! $staf) {
            $user->profilPelanggan()->cartItems()
                ->whereIn('product_id', collect($data['items'])->pluck('product_id')->all())->delete();
        }

        if ($staf) {
            return redirect()->route('staf.pesanan.show', $order)
                ->with('success', 'Pesanan dicatat. Bacakan ringkasan kepada pelanggan, lalu konfirmasi untuk menerbitkan nota.');
        }

        return redirect()->route('pelanggan.pesanan.show', $order)
            ->with('success', 'Pesanan terkirim. Toko akan mengonfirmasi pesanan Anda.');
    }
    public function show(Request $request, Order $order)
    {
        $user = $request->user();
        $this->otorisasi($user, $order);

        return view('pesanan.show', [
            'order' => $order->load(['customer', 'items.product', 'payments.pencatat', 'sopir', 'pembuat']),
            'staf' => $user->isStaf(),
            'owner' => $user->isOwner(),
            'rp' => $this->prefixRoute($user),
        ]);
    }

    // F-05: nota yang dapat dicetak atau dikirim (ID-C8)
    public function nota(Request $request, Order $order)
    {
        $this->otorisasi($request->user(), $order);

        return view('pesanan.nota', [
            'order' => $order->load(['customer', 'items', 'payments']),
        ]);
    }

    public function konfirmasi(Request $request, Order $order)
    {
        $request->validate(['perkiraan_antar' => ['nullable', 'date']]);
        $this->layanan->konfirmasi($order, $request->input('perkiraan_antar'), $request->user());

        return back()->with('success', 'Pesanan dikonfirmasi. Nota resmi sudah terbit dan stok sudah dikurangi.');
    }

    public function batal(Request $request, Order $order)
    {
        $this->layanan->batalkan($order, $request->user());

        return back()->with('success', 'Pesanan dibatalkan.');
    }

    public function bayar(Request $request, Order $order)
    {
        $data = $request->validate([
            'jumlah' => ['required', 'integer', 'min:1'],
            'metode' => ['required', Rule::in(Order::METODE_BAYAR)],
            'tanggal' => ['required', 'date'],
            'catatan' => ['nullable', 'string', 'max:255'],
            'bukti' => ['nullable', 'image', 'max:3072'],
        ]);

        $data['bukti'] = $request->hasFile('bukti') ? $request->file('bukti')->store('bukti', 'public') : null;
        $this->layanan->catatPembayaran($order, (int) $data['jumlah'], $data, $request->user());

        return back()->with('success', 'Pembayaran dicatat.');
    }

    public function selisih(Request $request, Order $order)
    {
        $data = $request->validate(['catatan_selisih' => ['required', 'string', 'max:1000']]);
        $this->layanan->catatSelisih($order, $data['catatan_selisih'], $request->user());

        return back()->with('success', 'Selisih dicatat pada nota.');
    }

    // ID-D6: pelanggan mengonfirmasi barang sudah diterima
    public function terimaPelanggan(Request $request, Order $order)
    {
        $user = $request->user();
        $this->otorisasi($user, $order);

        $request->validate([
            'ada_selisih' => ['nullable', 'boolean'],
            'catatan_selisih' => ['required_if:ada_selisih,1', 'nullable', 'string', 'max:1000'],
        ]);

        $this->layanan->terima($order, [
            'penerima' => $order->customer->nama,
            'ada_selisih' => $request->boolean('ada_selisih'),
            'catatan_selisih' => $request->input('catatan_selisih'),
        ], 'pelanggan');

        return back()->with('success', 'Terima kasih, penerimaan barang sudah dikonfirmasi.');
    }
}
