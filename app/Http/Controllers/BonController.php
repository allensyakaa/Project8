<?php

namespace App\Http\Controllers;

use App\Models\Customer;
use App\Models\Order;
use App\Models\Payment;
use App\Services\OrderService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

/**
 * F-06: saldo bon per pelanggan. Nota belum lunas = bon, dihitung langsung dari nota dan pembayaran,
 * bukan dari buku terpisah.
 */
class BonController extends Controller
{
    public function __construct(private OrderService $layanan)
    {
    }

    // Rincian bon untuk pelanggan lama (ID-C6)
    public function pelanggan(Request $request)
    {
        $customer = $request->user()->profilPelanggan();

        return view('pelanggan.bon', [
            'customer' => $customer,
            'nota' => $customer->notaBelumLunas()->get(),
            'riwayat' => $this->riwayatPembayaran($customer),
        ]);
    }

    public function index()
    {
        $pelanggan = Customer::whereHas('orders', fn ($q) => $q->berlaku()->belumLunas())
            ->with(['orders' => fn ($q) => $q->berlaku()->belumLunas()])
            ->get()
            ->map(function (Customer $c) {
                $c->saldo = $c->orders->sum(fn (Order $o) => $o->sisa());
                $c->jumlah_nota = $c->orders->count();
                $c->terlambat = $c->orders->filter(fn (Order $o) => $o->terlambat())->count();

                return $c;
            })
            ->sortByDesc('saldo')
            ->values();

        return view('staf.bon.index', [
            'pelanggan' => $pelanggan,
            'totalBon' => $pelanggan->sum('saldo'),
        ]);
    }

    public function show(Customer $customer)
    {
        return view('staf.bon.show', [
            'customer' => $customer,
            'nota' => $customer->notaBelumLunas()->get(),
            'riwayat' => $this->riwayatPembayaran($customer),
        ]);
    }

    // ID-C4: kasir memilih nota mana yang dibayar. Bon lama dan nota baru dicatat terpisah per nota.
    public function bayar(Request $request, Customer $customer)
    {
        $request->validate([
            'pilih' => ['required', 'array', 'min:1'],
            'pilih.*' => ['integer'],
            'jumlah' => ['nullable', 'array'],
            'jumlah.*' => ['nullable', 'integer', 'min:1'],
            'metode' => ['required', Rule::in(Order::METODE_BAYAR)],
            'tanggal' => ['required', 'date'],
            'catatan' => ['nullable', 'string', 'max:255'],
        ], [
            'pilih.required' => 'Centang minimal satu nota yang dibayar.',
        ]);

        DB::transaction(function () use ($request, $customer) {
            $nota = $customer->notaBelumLunas()->whereIn('id', $request->input('pilih'))->get();
            if ($nota->isEmpty()) {
                throw ValidationException::withMessages(['aksi' => 'Nota yang dipilih tidak ditemukan atau sudah lunas.']);
            }

            foreach ($nota as $o) {
                // Kosong = bayar lunas sisa tagihan nota tersebut
                $jumlah = (int) ($request->input("jumlah.{$o->id}") ?: $o->sisa());
                $this->layanan->catatPembayaran($o, $jumlah, [
                    'metode' => $request->input('metode'),
                    'tanggal' => $request->input('tanggal'),
                    'catatan' => $request->input('catatan'),
                ], $request->user());
            }
        });

        return back()->with('success', 'Pembayaran bon dicatat.');
    }

    private function riwayatPembayaran(Customer $customer)
    {
        return Payment::whereHas('order', fn ($q) => $q->where('customer_id', $customer->id))
            ->with('order')->latest()->take(15)->get();
    }
}
