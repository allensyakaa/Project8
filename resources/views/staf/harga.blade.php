@extends('layouts.app')
@section('title', 'Harga & Ketersediaan')
@section('content')
  <h1 class="h2 mb-1">Harga &amp; Ketersediaan</h1>
  <p class="text-secondary mb-4">Daftar harga terbaru untuk pelanggan biasa dan langganan. Status ketersediaan tidak menampilkan jumlah stok.</p>

  <form method="GET" class="row g-2 mb-4">
    <div class="col-md-6"><input type="search" name="q" value="{{ request('q') }}" class="form-control" placeholder="Cari nama, ciri, kegunaan, warna..." autofocus></div>
    <div class="col-md-3">
      <select name="jenis" class="form-select">
        <option value="">Semua jenis</option>
        @foreach ($daftarJenis as $j)<option value="{{ $j }}" @selected(request('jenis') === $j)>{{ $j }}</option>@endforeach
      </select>
    </div>
    <div class="col-md-3"><button class="btn btn-outline-primary w-100">Cari</button></div>
  </form>

  <div class="card card-lg"><div class="card-body">
    <div class="table-responsive">
      <table class="table table-hover align-middle mb-0">
        <thead><tr><th>Barang</th><th>Satuan</th><th class="text-end">Harga biasa</th><th class="text-end">Harga langganan</th><th>Harga diperbarui</th><th>Ketersediaan</th></tr></thead>
        <tbody>
          @forelse ($produk as $p)
            <tr>
              <td><div class="fw-semibold">{{ $p->name }}</div><div class="small text-secondary">{{ $p->jenis }}@if ($p->varian()) · {{ $p->varian() }}@endif</div></td>
              <td>{{ $p->satuan }}</td>
              <td class="text-end">@rupiah($p->price)</td>
              <td class="text-end">@rupiah($p->price_langganan > 0 ? $p->price_langganan : $p->price)</td>
              <td class="small">{{ $p->harga_updated_at?->format('d/m/Y') ?? '-' }}</td>
              <td><span class="badge {{ $p->ketersediaanBadge() }}">{{ $p->ketersediaanLabel() }}</span></td>
            </tr>
          @empty
            <tr><td colspan="6" class="text-center text-secondary py-5">Barang tidak ditemukan.</td></tr>
          @endforelse
        </tbody>
      </table>
    </div>
  </div></div>
@endsection
