<!DOCTYPE html>
<html lang="id">
  <head>
    @include('partials.head.head-meta')
    <title>Nota {{ $order->nomor_nota }}</title>
    @include('partials.head.head-links')
    <style>
      @media print { .no-print { display: none !important; } body { background: #fff; } }
    </style>
  </head>
  <body>
    <div class="container py-6" style="max-width:780px">
      <div class="no-print mb-4 d-flex gap-2">
        <button onclick="window.print()" class="btn btn-primary">Cetak</button>
        <button onclick="window.close()" class="btn btn-light">Tutup</button>
      </div>

      <div class="d-flex justify-content-between border-bottom pb-3 mb-4">
        <div>
          <h2 class="mb-0">{{ config('app.name') }}</h2>
          <div class="text-secondary">Toko material aluminium</div>
        </div>
        <div class="text-end">
          <div class="fs-4 fw-bold">NOTA</div>
          <div>{{ $order->nomor_nota }}</div>
          @if ($order->status === 'menunggu_konfirmasi')<div class="badge bg-secondary">DRAF - belum dikonfirmasi</div>@endif
          @if ($order->status === 'dibatalkan')<div class="badge bg-danger">DIBATALKAN</div>@endif
        </div>
      </div>

      <div class="row mb-4">
        <div class="col-6">
          <div class="text-secondary small">Pelanggan</div>
          <div class="fw-semibold">{{ $order->customer->nama }}</div>
          @if ($order->customer->telepon)<div>{{ $order->customer->telepon }}</div>@endif
        </div>
        <div class="col-6">
          <div class="text-secondary small">Tanggal</div>
          <div>{{ $order->created_at->format('d/m/Y H:i') }}</div>
          <div class="text-secondary small mt-2">Alamat pengantaran</div>
          <div>{{ $order->alamat }}</div>
        </div>
      </div>

      <table class="table table-bordered align-middle">
        <thead><tr><th>Barang</th><th>Jumlah</th><th class="text-end">Harga</th><th class="text-end">Subtotal</th></tr></thead>
        <tbody>
          @foreach ($order->items as $i)
            <tr>
              <td>{{ $i->nama_barang }}@if ($i->ukuran_potong)<div class="small text-secondary">Potong: {{ $i->ukuran_potong }}</div>@endif</td>
              <td>@qty($i->jumlah) {{ $i->satuan }}</td>
              <td class="text-end">@rupiah($i->harga_satuan)</td>
              <td class="text-end">@rupiah($i->subtotal)</td>
            </tr>
          @endforeach
        </tbody>
        <tfoot>
          <tr><th colspan="3" class="text-end">Total</th><th class="text-end">@rupiah($order->total_harga)</th></tr>
          <tr><td colspan="3" class="text-end">Dibayar</td><td class="text-end">@rupiah($order->total_dibayar)</td></tr>
          <tr><th colspan="3" class="text-end">Sisa</th><th class="text-end">@rupiah($order->sisa())</th></tr>
        </tfoot>
      </table>

      <p class="mb-1">Status pembayaran: <strong>{{ $order->bayarLabel() }}</strong></p>
      @if ($order->sisa() > 0 && $order->jatuh_tempo)<p class="mb-1">Jatuh tempo: {{ $order->jatuh_tempo->format('d/m/Y') }}</p>@endif
      <p class="text-secondary small mt-4">Mohon cocokkan barang dengan nota saat diterima.</p>
    </div>
  </body>
</html>
