@extends('layouts.app')
@section('title', 'Katalog Barang')
@section('content')
  <div class="d-flex justify-content-between align-items-center flex-wrap gap-3 mb-4">
    <div>
      <h1 class="h2 mb-1">Katalog Barang</h1>
      <p class="text-secondary mb-0">Tidak tahu nama barangnya? Cari lewat kegunaan, misalnya "jendela geser".</p>
    </div>
    <a href="{{ route('pelanggan.keranjang') }}" class="btn btn-primary">
      <i class="ti ti-shopping-cart"></i> Keranjang @if ($jumlahKeranjang)
      <span class="badge bg-white text-primary">{{ $jumlahKeranjang }}</span>@endif
    </a>
  </div>

  <form method="GET" class="row g-2 mb-6">
    <div class="col-md-6"><input type="search" name="q" value="{{ request('q') }}" class="form-control" placeholder="Cari nama, ciri, kegunaan, warna..."></div>
    <div class="col-md-3">
      <select name="jenis" class="form-select">
        <option value="">Semua jenis</option>
        @foreach ($daftarJenis as $j)<option value="{{ $j }}" @selected(request('jenis') === $j)>{{ $j }}</option>@endforeach
      </select>
    </div>
    <div class="col-md-3"><button class="btn btn-outline-primary w-100">Cari</button></div>
  </form>

  <div class="row g-4">
    @forelse ($produk as $p)
      <div class="col-xl-3 col-lg-4 col-md-6">
        <div class="card card-lg h-100">
          @if ($p->foto)
            <img src="{{ asset('storage/'.$p->foto) }}" class="card-img-top" style="height:160px;object-fit:cover" alt="{{ $p->name }}">
          @else
            <div class="d-flex align-items-center justify-content-center bg-light text-secondary" style="height:160px"><i class="ti ti-photo fs-1"></i></div>
          @endif
          <div class="card-body d-flex flex-column">
            <span class="badge bg-secondary-subtle text-secondary align-self-start mb-2">{{ $p->jenis }}</span>
            <h5 class="mb-1">{{ $p->name }}</h5>
            <p class="small text-secondary mb-2">{{ $p->varian() ?: 'Ukuran standar' }}</p>
            @if ($p->kegunaan)<p class="small mb-2">Untuk: {{ $p->kegunaan }}</p>@endif
            <div class="mt-auto">
              <div class="fw-bold mb-2">@rupiah($p->priceFor($customer)) <span class="fw-normal text-secondary">/ {{ $p->satuan }}</span></div>
                <form method="POST" action="{{ route('pelanggan.keranjang.store') }}">
                @csrf
                <input type="hidden" name="product_id" value="{{ $p->id }}">
                <button class="btn btn-sm btn-primary w-100"><i class="ti ti-shopping-cart-plus"></i> Tambah ke Keranjang</button>
              </form>
            </div>
          </div>
        </div>
      </div>
    @empty
      <div class="col-12"><div class="alert alert-light">Barang tidak ditemukan. Coba kata kunci lain atau hubungi toko.</div></div>
    @endforelse
  </div>
@endsection
