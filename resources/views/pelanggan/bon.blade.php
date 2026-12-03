@extends('layouts.app')
@section('title', 'Bon Saya')
@section('content')
  <h1 class="h2 mb-1">Bon Saya</h1>
  <p class="text-secondary mb-6">Rincian nota yang belum lunas dan bukti pembayaran Anda.</p>

  <div class="row g-6 mb-6">
    @include('partials.stat-card', ['icon' => 'ti-notebook', 'label' => 'Total bon belum lunas', 'value' => 'Rp '.number_format($nota->sum(fn ($o) => $o->sisa()), 0, ',', '.')])
    @include('partials.stat-card', ['icon' => 'ti-receipt', 'label' => 'Nota belum lunas', 'value' => $nota->count()])
  </div>

  <div class="card card-lg mb-6"><div class="card-body">
    <h5 class="mb-3">Nota Belum Lunas</h5>
    <div class="table-responsive">
      <table class="table align-middle mb-0">
        <thead><tr><th>Nota</th><th>Tanggal</th><th>Jatuh tempo</th><th class="text-end">Total</th><th class="text-end">Sudah dibayar</th><th class="text-end">Sisa</th><th>Status</th></tr></thead>
        <tbody>
          @forelse ($nota as $o)
            <tr>
              <td><a href="{{ route('pelanggan.pesanan.show', $o) }}">{{ $o->nomor_nota }}</a></td>
              <td>{{ $o->created_at->format('d/m/Y') }}</td>
              <td>{{ $o->jatuh_tempo?->format('d/m/Y') }}</td>
              <td class="text-end">@rupiah($o->total_harga)</td>
              <td class="text-end">@rupiah($o->total_dibayar)</td>
              <td class="text-end fw-semibold">@rupiah($o->sisa())</td>
              <td><span class="badge {{ $o->bayarBadge() }}">{{ $o->bayarLabel() }}</span></td>
            </tr>
          @empty
            <tr><td colspan="7" class="text-center text-secondary py-5">Tidak ada bon. Semua nota Anda sudah lunas 🎉</td></tr>
          @endforelse
        </tbody>
      </table>
    </div>
  </div></div>

  <div class="card card-lg"><div class="card-body">
    <h5 class="mb-3">Bukti Pembayaran Terakhir</h5>
    @include('pelanggan._riwayat-bayar', ['riwayat' => $riwayat])
  </div></div>
@endsection
