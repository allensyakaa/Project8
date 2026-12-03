@extends('layouts.app')
@section('title', 'Data Pelanggan')
@section('content')
  <div class="d-flex justify-content-between align-items-center mb-4">
    <h1 class="h2 mb-0">Data Pelanggan</h1>
    <a href="{{ route('staf.pelanggan.create') }}" class="btn btn-primary">+ Tambah Pelanggan</a>
  </div>
  <form method="GET" class="row g-2 mb-4">
    <div class="col-md-6"><input type="search" name="q" value="{{ request('q') }}" class="form-control" placeholder="Cari nama atau telepon"></div>
    <div class="col-md-2"><button class="btn btn-outline-primary w-100">Cari</button></div>
  </form>
  <div class="card card-lg"><div class="card-body">
    <div class="table-responsive">
      <table class="table table-hover align-middle mb-0">
        <thead><tr><th>Nama</th><th>Telepon</th><th>Wilayah</th><th>Status</th><th>Pesanan</th><th></th></tr></thead>
        <tbody>
          @forelse ($pelanggan as $u)
            <tr>
              <td>{{ $u->nama }}@if ($u->user_id) <span class="badge bg-info-subtle text-info">punya akun</span>@endif</td>
              <td>{{ $u->telepon ?? '-' }}</td>
              <td>{{ \App\Models\Order::WILAYAH[$u->wilayah] }}@if ($u->kota) · {{ $u->kota }}@endif</td>
              <td>@if ($u->is_langganan)<span class="badge bg-warning text-dark">⭐ Langganan</span>@else<span class="text-secondary">Biasa</span>@endif</td>
              <td>{{ $u->orders_count }}</td>
              <td class="text-end text-nowrap">
                <a href="{{ route('staf.pelanggan.show', $u) }}" class="btn btn-sm btn-outline-primary">Detail</a>
                @if (auth()->user()->isOwner())
                  <form method="POST" action="{{ route('owner.pelanggan.langganan', $u) }}" class="d-inline">
                    @csrf @method('PATCH')
                    <button class="btn btn-sm btn-outline-secondary">{{ $u->is_langganan ? 'Cabut langganan' : 'Jadikan langganan' }}</button>
                  </form>
                @endif
              </td>
            </tr>
          @empty
            <tr><td colspan="6" class="text-center text-secondary py-5">Belum ada pelanggan.</td></tr>
          @endforelse
        </tbody>
      </table>
    </div>
  </div></div>
@endsection
