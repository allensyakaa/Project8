@extends('layouts.app')
@section('title', 'Stok')
@section('content')
  <h1 class="h2 mb-1">Stok Barang</h1>
  <p class="text-secondary mb-6">Stok berkurang otomatis saat nota dikonfirmasi dan bertambah saat barang dari pemasok dicatat.</p>

  @if ($hitungan->count())
    <div class="card card-lg border-warning mb-6"><div class="card-body">
      <h5 class="mb-3">Selisih Hasil Hitung Gudang ({{ $hitungan->count() }})</h5>
      <div class="table-responsive">
        <table class="table align-middle mb-0">
          <thead><tr><th>Barang</th><th class="text-end">Di catatan</th><th class="text-end">Hitungan fisik</th><th class="text-end">Selisih</th><th>Dihitung oleh</th><th></th></tr></thead>
          <tbody>
            @foreach ($hitungan as $h)
              <tr>
                <td>{{ $h->product->label() }}</td>
                <td class="text-end">@qty($h->stok_catatan)</td>
                <td class="text-end">@qty($h->stok_fisik)</td>
                <td class="text-end fw-bold {{ $h->selisih < 0 ? 'text-danger' : 'text-success' }}">{{ $h->selisih > 0 ? '+' : '' }}@qty($h->selisih)</td>
                <td>{{ $h->penghitung->name ?? '-' }} <span class="small text-secondary">{{ $h->created_at->format('d/m H:i') }}</span></td>
                <td class="text-end text-nowrap">
                  <form method="POST" action="{{ route('owner.stok.terapkan', $h) }}" class="d-inline">@csrf<button class="btn btn-sm btn-primary">Terapkan ke stok</button></form>
                  <form method="POST" action="{{ route('owner.stok.abaikan', $h) }}" class="d-inline">@csrf<button class="btn btn-sm btn-outline-secondary">Abaikan</button></form>
                </td>
              </tr>
            @endforeach
          </tbody>
        </table>
      </div>
    </div></div>
  @endif

  <form method="GET" class="row g-2 mb-4">
    <div class="col-md-5"><input type="search" name="q" value="{{ request('q') }}" class="form-control" placeholder="Cari barang"></div>
    <div class="col-md-2"><button class="btn btn-outline-primary w-100">Cari</button></div>
  </form>

  <div class="card card-lg mb-6"><div class="card-body">
    <h5 class="mb-3">Stok Saat Ini</h5>
    <div class="table-responsive">
      <table class="table align-middle mb-0">
        <thead><tr><th>Barang</th><th class="text-end">Stok</th><th class="text-end">Minimum</th><th>Status</th><th style="min-width:380px">Penyesuaian manual (+ / -)</th></tr></thead>
        <tbody>
          @foreach ($products as $p)
            <tr>
              <td>{{ $p->label() }} <span class="small text-secondary">/ {{ $p->satuan }}</span></td>
              <td class="text-end fw-semibold">@qty($p->stok)</td>
              <td class="text-end">@qty($p->stok_minimum)</td>
              <td><span class="badge {{ $p->ketersediaanBadge() }}">{{ $p->ketersediaanLabel() }}</span></td>
              <td>
                <form method="POST" action="{{ route('owner.stok.penyesuaian', $p) }}" class="d-flex gap-2">
                  @csrf
                  <input type="number" name="jumlah" step="0.01" class="form-control form-control-sm" style="max-width:90px" placeholder="+/-" required>
                  <input type="text" name="catatan" class="form-control form-control-sm" placeholder="Alasan" required>
                  <button class="btn btn-sm btn-outline-primary">Simpan</button>
                </form>
              </td>
            </tr>
          @endforeach
        </tbody>
      </table>
    </div>
  </div></div>

  <div class="card card-lg"><div class="card-body">
    <h5 class="mb-3">Riwayat Perubahan Stok</h5>
    <div class="table-responsive">
      <table class="table table-sm mb-0">
        <thead><tr><th>Waktu</th><th>Barang</th><th>Jenis</th><th class="text-end">Perubahan</th><th class="text-end">Stok setelah</th><th>Oleh</th><th>Catatan</th></tr></thead>
        <tbody>
          @forelse ($riwayat as $m)
            <tr>
              <td>{{ $m->created_at->format('d/m H:i') }}</td>
              <td>{{ $m->product->label() }}</td>
              <td>{{ \App\Models\StockMovement::TIPE[$m->tipe] ?? $m->tipe }}</td>
              <td class="text-end {{ $m->jumlah < 0 ? 'text-danger' : 'text-success' }}">{{ $m->jumlah > 0 ? '+' : '' }}@qty($m->jumlah)</td>
              <td class="text-end">@qty($m->stok_setelah)</td>
              <td>{{ $m->user->name ?? '-' }}</td>
              <td class="small text-secondary">{{ $m->catatan }}</td>
            </tr>
          @empty
            <tr><td colspan="7" class="text-secondary">Belum ada perubahan stok.</td></tr>
          @endforelse
        </tbody>
      </table>
    </div>
  </div></div>
@endsection
