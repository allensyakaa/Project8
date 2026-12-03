<?php

namespace App\Http\Controllers;

use App\Models\Product;
use App\Models\PurchaseOrder;
use App\Models\Supplier;
use App\Services\OrderService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/**
 * F-04 (pemilik): daftar barang menipis, pesan ulang ke pemasok, dan pencatatan barang yang diterima/kosong di pemasok.
 */
class PesanUlangController extends Controller
{
    public function __construct(private OrderService $layanan)
    {
    }

    public function index()
    {
        return view('owner.pesanulang.index', [
            'menipis' => Product::aktif()->whereColumn('stok', '<=', 'stok_minimum')->orderBy('stok')->orderBy('name')->get(),
            'pemasok' => Supplier::orderBy('nama')->get(),
            'pesanan' => PurchaseOrder::with(['supplier', 'items'])->latest()->take(15)->get(),
        ]);
    }

    public function store(Request $request)
    {
        $data = $request->validate([
            'supplier_id' => ['required', 'exists:suppliers,id'],
            'pilih' => ['required', 'array', 'min:1'],
            'pilih.*' => ['integer', 'exists:products,id'],
            'jumlah' => ['required', 'array'],
            'jumlah.*' => ['nullable', 'numeric', 'gt:0'],
            'catatan' => ['nullable', 'string', 'max:255'],
        ], [
            'pilih.required' => 'Centang minimal satu barang yang akan dipesan.',
            'supplier_id.required' => 'Pilih pemasok terlebih dahulu.',
        ]);

        $po = DB::transaction(function () use ($data, $request) {
            $po = PurchaseOrder::create([
                'supplier_id' => $data['supplier_id'],
                'status' => 'dipesan',
                'tanggal_pesan' => now()->toDateString(),
                'catatan' => $data['catatan'] ?? null,
                'dibuat_oleh' => $request->user()->id,
            ]);

            foreach ($data['pilih'] as $id) {
                $jumlah = (float) ($data['jumlah'][$id] ?? 0);
                if ($jumlah <= 0) {
                    throw ValidationException::withMessages(['aksi' => 'Isi jumlah pesan untuk setiap barang yang dicentang.']);
                }
                $po->items()->create(['product_id' => $id, 'jumlah_pesan' => $jumlah]);
            }

            return $po;
        });

        return redirect()->route('owner.pesanulang.show', $po)->with('success', 'Pesanan ke pemasok dicatat.');
    }

    public function show(PurchaseOrder $po)
    {
        return view('owner.pesanulang.show', [
            'po' => $po->load(['supplier', 'items.product']),
        ]);
    }

    // Catat barang yang datang dan barang yang ternyata kosong di pemasok
    public function terima(Request $request, PurchaseOrder $po)
    {
        $request->validate([
            'diterima' => ['nullable', 'array'],
            'diterima.*' => ['nullable', 'numeric', 'min:0'],
            'kosong' => ['nullable', 'array'],
        ]);

        DB::transaction(function () use ($request, $po) {
            $po = PurchaseOrder::query()->lockForUpdate()->findOrFail($po->id);
            if ($po->status !== 'dipesan') {
                throw ValidationException::withMessages(['aksi' => 'Pesanan ini sudah selesai dicatat.']);
            }

            $kosongIds = (array) $request->input('kosong', []);

            foreach ($po->items()->get() as $item) {
                $kosong = array_key_exists($item->id, $kosongIds);
                $diterima = $kosong ? 0.0 : (float) ($request->input("diterima.{$item->id}") ?: 0);

                $item->update(['tersedia' => ! $kosong, 'jumlah_diterima' => $diterima]);

                if ($diterima > 0) {
                    $product = Product::query()->lockForUpdate()->findOrFail($item->product_id);
                    $this->layanan->mutasiStok($product, $diterima, 'pembelian', $request->user(), 'Dari pemasok #'.$po->id);
                }
            }

            $po->update(['status' => 'diterima', 'tanggal_terima' => now()->toDateString()]);
        });

        return back()->with('success', 'Penerimaan barang dicatat dan stok bertambah.');
    }

    public function simpanPemasok(Request $request)
    {
        $data = $request->validate([
            'nama' => ['required', 'string', 'max:255'],
            'telepon' => ['nullable', 'string', 'max:30'],
            'catatan' => ['nullable', 'string', 'max:255'],
        ]);
        Supplier::create($data);

        return back()->with('success', 'Pemasok ditambahkan.');
    }
}
