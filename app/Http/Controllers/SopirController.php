<?php

namespace App\Http\Controllers;

use App\Models\Order;
use App\Services\OrderService;
use Illuminate\Http\Request;

/**
 * Tampilan sopir (ponsel): F-08 daftar tujuan antar dan konfirmasi penerimaan. Sopir tidak melihat harga.
 */
class SopirController extends Controller
{
    public function __construct(private OrderService $layanan)
    {
    }

    public function show(Request $request, Order $order)
    {
        $this->pastikanBolehDibuka($request, $order);

        return view('sopir.show', [
            'order' => $order->load(['customer', 'items']),
        ]);
    }

    public function mulai(Request $request, Order $order)
    {
        $this->layanan->mulaiAntar($order, $request->user());

        return redirect()->route('sopir.antaran.show', $order)->with('success', 'Pengantaran dimulai.');
    }

    public function terima(Request $request, Order $order)
    {
        $this->pastikanBolehDibuka($request, $order);

        $request->validate([
            'penerima' => ['required', 'string', 'max:255'],
            'ada_selisih' => ['nullable', 'boolean'],
            'catatan_selisih' => ['required_if:ada_selisih,1', 'nullable', 'string', 'max:1000'],
            'bukti_terima' => ['nullable', 'image', 'max:3072'],
        ], [
            'penerima.required' => 'Isi nama penerima barang.',
        ]);

        $this->layanan->terima($order, [
            'penerima' => $request->input('penerima'),
            'ada_selisih' => $request->boolean('ada_selisih'),
            'catatan_selisih' => $request->input('catatan_selisih'),
            'bukti_terima' => $request->hasFile('bukti_terima') ? $request->file('bukti_terima')->store('terima', 'public') : null,
        ], 'sopir');

        return redirect()->route('sopir.dashboard')->with('success', 'Penerimaan barang dicatat.');
    }

    // Sopir hanya membuka pesanan yang siap antar atau sedang ia antar
    private function pastikanBolehDibuka(Request $request, Order $order): void
    {
        $milikSaya = $order->sopir_id === $request->user()->id;
        abort_unless(
            $order->status === 'dimuat' || (in_array($order->status, ['diantar', 'diterima'], true) && $milikSaya),
            404
        );
    }
}
