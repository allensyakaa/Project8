@extends('layouts.app')
@section('title', 'Laporan')
@section('content')
  <div class="d-flex justify-content-between align-items-center flex-wrap gap-3 mb-4">
    <div>
      <h1 class="h2 mb-1">Laporan Penjualan &amp; Piutang</h1>
      <p class="text-secondary mb-0">Dibuat otomatis dari nota, pembayaran, dan harga modal.</p>
    </div>
    <button onclick="window.print()" class="btn btn-outline-primary"><i class="ti ti-printer"></i> Cetak</button>
  </div>

  <form method="GET" class="row g-2 mb-6">
    <div class="col-md-3"><label class="form-label small mb-1">Dari</label><input type="date" name="dari" value="{{ $dari->format('Y-m-d') }}" class="form-control"></div>
    <div class="col-md-3"><label class="form-label small mb-1">Sampai</label><input type="date" name="sampai" value="{{ $sampai->format('Y-m-d') }}" class="form-control"></div>
    <div class="col-md-2 d-flex align-items-end"><button class="btn btn-primary w-100">Tampilkan</button></div>
  </form>

  <div class="row g-6 mb-6">
    @include('partials.stat-card', ['icon' => 'ti-receipt', 'label' => 'Jumlah nota', 'value' => $jumlahNota])
    @include('partials.stat-card', ['icon' => 'ti-chart-bar', 'label' => 'Penjualan', 'value' => 'Rp '.number_format($penjualan, 0, ',', '.')])
    @include('partials.stat-card', ['icon' => 'ti-cash', 'label' => 'Sudah dibayar', 'value' => 'Rp '.number_format($terbayar, 0, ',', '.')])
    @include('partials.stat-card', ['icon' => 'ti-trending-up', 'label' => 'Laba kotor (perkiraan)', 'value' => 'Rp '.number_format($labaKotor, 0, ',', '.')])
  </div>

  <div class="row g-6 mb-6">
    <div class="col-lg-6"><div class="card card-lg h-100"><div class="card-body">
      <h5 class="mb-3">Penjualan per Hari</h5>
      <table class="table table-sm mb-0">
        <thead><tr><th>Tanggal</th><th class="text-end">Nota</th><th class="text-end">Total</th></tr></thead>
        <tbody>
          @forelse ($perHari as $tgl => $r)
            <tr><td>{{ \Illuminate\Support\Carbon::parse($tgl)->format('d/m/Y') }}</td><td class="text-end">{{ $r['nota'] }}</td><td class="text-end">@rupiah($r['total'])</td></tr>
          @empty
            <tr><td colspan="3" class="text-secondary">Tidak ada penjualan pada periode ini.</td></tr>
          @endforelse
        </tbody>
      </table>
    </div></div></div>
    <div class="col-lg-6"><div class="card card-lg h-100"><div class="card-body">
      <h5 class="mb-3">Pelanggan Teratas</h5>
      <table class="table table-sm mb-0">
        <thead><tr><th>Pelanggan</th><th class="text-end">Nota</th><th class="text-end">Total</th></tr></thead>
        <tbody>
          @forelse ($perPelanggan as $r)
            <tr><td>{{ $r['nama'] }}</td><td class="text-end">{{ $r['nota'] }}</td><td class="text-end">@rupiah($r['total'])</td></tr>
          @empty
            <tr><td colspan="3" class="text-secondary">-</td></tr>
          @endforelse
        </tbody>
      </table>
    </div></div></div>
  </div>

  <div class="card card-lg mb-6"><div class="card-body">
    <h5 class="mb-3">Barang Terlaris</h5>
    <div class="table-responsive">
      <table class="table table-sm mb-0">
        <thead><tr><th>Barang</th><th class="text-end">Terjual</th><th class="text-end">Omzet</th><th class="text-end">Laba kotor</th></tr></thead>
        <tbody>
          @forelse ($perBarang as $r)
            <tr><td>{{ $r['nama'] }}</td><td class="text-end">@qty($r['jumlah']) {{ $r['satuan'] }}</td><td class="text-end">@rupiah($r['omzet'])</td><td class="text-end">@rupiah($r['laba'])</td></tr>
          @empty
            <tr><td colspan="4" class="text-secondary">-</td></tr>
          @endforelse
        </tbody>
      </table>
    </div>
  </div></div>

  <div class="card card-lg"><div class="card-body">
    <h5 class="mb-1">Piutang Pelanggan (semua nota belum lunas)</h5>
    <p class="text-secondary small">Total: <strong>@rupiah($totalPiutang)</strong></p>
    <div class="table-responsive">
      <table class="table table-sm align-middle mb-0">
        <thead><tr><th>Pelanggan</th><th class="text-end">Nota</th><th class="text-end">Lewat jatuh tempo</th><th class="text-end">Saldo</th><th></th></tr></thead>
        <tbody>
          @forelse ($piutang as $r)
            <tr>
              <td>{{ $r['customer']->nama }}</td>
              <td class="text-end">{{ $r['nota'] }}</td>
              <td class="text-end">{{ $r['terlambat'] ?: '-' }}</td>
              <td class="text-end fw-semibold">@rupiah($r['saldo'])</td>
              <td class="text-end"><a href="{{ route('staf.bon.show', $r['customer']) }}" class="btn btn-sm btn-outline-primary">Rincian</a></td>
            </tr>
          @empty
            <tr><td colspan="5" class="text-secondary">Tidak ada piutang.</td></tr>
          @endforelse
        </tbody>
      </table>
    </div>
  </div></div>
@endsection
