@extends('layouts.app')
@section('title', 'Bon '.$customer->nama)
@section('content')
  <a href="{{ route('staf.bon.index') }}" class="text-secondary">&larr; Bon pelanggan</a>
  <h1 class="h2 mt-2 mb-1">{{ $customer->nama }}</h1>
  <p class="text-secondary mb-6">Centang nota yang dibayar sekarang. Nota pesanan baru dicatat terpisah dari bon lama.</p>

  <form method="POST" action="{{ route('staf.bon.bayar', $customer) }}">
    @csrf
    <div class="card card-lg mb-6"><div class="card-body">
      <h5 class="mb-3">Nota Belum Lunas</h5>
      <div class="table-responsive">
        <table class="table align-middle mb-0">
          <thead><tr><th></th><th>Nota</th><th>Tanggal</th><th>Jatuh tempo</th><th class="text-end">Total</th><th class="text-end">Sisa</th><th style="width:170px">Dibayar sekarang</th></tr></thead>
          <tbody>
            @forelse ($nota as $o)
              <tr>
                <td><input type="checkbox" class="form-check-input" name="pilih[]" value="{{ $o->id }}"></td>
                <td><a href="{{ route('staf.pesanan.show', $o) }}">{{ $o->nomor_nota }}</a></td>
                <td>{{ $o->created_at->format('d/m/Y') }}</td>
                <td>{{ $o->jatuh_tempo?->format('d/m/Y') }} @if ($o->terlambat())<span class="badge bg-danger">lewat</span>@endif</td>
                <td class="text-end">@rupiah($o->total_harga)</td>
                <td class="text-end fw-semibold">@rupiah($o->sisa())</td>
                <td><input type="number" name="jumlah[{{ $o->id }}]" min="1" max="{{ $o->sisa() }}" class="form-control form-control-sm" placeholder="kosong = lunas"></td>
              </tr>
            @empty
              <tr><td colspan="7" class="text-center text-secondary py-5">Tidak ada nota yang belum lunas.</td></tr>
            @endforelse
          </tbody>
          @if ($nota->count())
            <tfoot><tr><th colspan="5" class="text-end">Saldo bon</th><th class="text-end">@rupiah($nota->sum(fn ($o) => $o->sisa()))</th><th></th></tr></tfoot>
          @endif
        </table>
      </div>
    </div></div>

    @if ($nota->count())
      <div class="card card-lg mb-6"><div class="card-body">
        <div class="row g-3 align-items-end">
          <div class="col-md-3"><label class="form-label">Metode</label>
            <select name="metode" class="form-select">@foreach (\App\Models\Order::METODE_BAYAR as $m)<option value="{{ $m }}">{{ \App\Models\Order::METODE[$m] }}</option>@endforeach</select></div>
          <div class="col-md-3"><label class="form-label">Tanggal</label><input type="date" name="tanggal" value="{{ now()->format('Y-m-d') }}" class="form-control" required></div>
          <div class="col-md-4"><label class="form-label">Catatan</label><input type="text" name="catatan" class="form-control"></div>
          <div class="col-md-2"><button class="btn btn-primary w-100">Catat bayar</button></div>
        </div>
      </div></div>
    @endif
  </form>

  <div class="card card-lg"><div class="card-body">
    <h5 class="mb-3">Pembayaran Terakhir</h5>
    @include('pelanggan._riwayat-bayar', ['riwayat' => $riwayat])
  </div></div>
@endsection
