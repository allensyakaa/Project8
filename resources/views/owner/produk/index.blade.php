@extends('layouts.app')
@section('title', 'Kelola Barang')
@section('content')
  <div class="d-flex justify-content-between align-items-center mb-4">
    <h1 class="h2 mb-0">Kelola Barang</h1>
    <a href="{{ route('owner.produk.create') }}" class="btn btn-primary">+ Tambah Barang</a>
  </div>
  <form method="GET" class="row g-2 mb-4">
    <div class="col-md-5"><input type="search" name="q" value="{{ request('q') }}" class="form-control" placeholder="Cari nama, kegunaan, warna..."></div>
    <div class="col-md-3">
      <select name="jenis" class="form-select"><option value="">Semua jenis</option>
        @foreach ($daftarJenis as $j)<option value="{{ $j }}" @selected(request('jenis') === $j)>{{ $j }}</option>@endforeach</select>
    </div>
    <div class="col-md-2"><button class="btn btn-outline-primary w-100">Cari</button></div>
  </form>
  <div class="card card-lg"><div class="card-body">
    <div class="table-responsive">
      <table class="table table-hover align-middle mb-0">
        <thead><tr><th>Barang</th><th>Satuan</th><th class="text-end">Harga umum</th><th class="text-end">Langganan</th><th class="text-end">Modal</th><th class="text-end">Stok</th><th>Status</th><th>Harga diperbarui</th><th></th></tr></thead>
        <tbody>
          @forelse ($products as $p)
            <tr class="{{ $p->aktif ? '' : 'text-secondary' }}">
              <td><div class="fw-semibold">{{ $p->name }}@unless ($p->aktif) <span class="badge bg-secondary">nonaktif</span>@endunless</div>
                <div class="small text-secondary">{{ $p->jenis }}@if ($p->varian()) · {{ $p->varian() }}@endif</div></td>
              <td>{{ $p->satuan }}</td>
              <td class="text-end">@rupiah($p->price)</td>
              <td class="text-end">@rupiah($p->price_langganan)</td>
              <td class="text-end">@rupiah($p->harga_modal)</td>
              <td class="text-end">@qty($p->stok) <span class="small text-secondary">(min @qty($p->stok_minimum))</span></td>
              <td><span class="badge {{ $p->ketersediaanBadge() }}">{{ $p->ketersediaanLabel() }}</span></td>
              <td class="small">{{ $p->harga_updated_at?->format('d/m/Y') ?? '-' }}</td>
              <td class="text-end text-nowrap">
                <a href="{{ route('owner.produk.edit', $p) }}" class="btn btn-sm btn-outline-primary">Edit</a>
                <form method="POST" action="{{ route('owner.produk.destroy', $p) }}" class="d-inline" onsubmit="return confirm('Hapus barang ini?')">
                  @csrf @method('DELETE')
                  <button class="btn btn-sm btn-outline-danger">Hapus</button>
                </form>
              </td>
            </tr>
          @empty
            <tr><td colspan="9" class="text-center text-secondary py-5">Belum ada barang.</td></tr>
          @endforelse
        </tbody>
      </table>
    </div>
  </div></div>
@endsection
