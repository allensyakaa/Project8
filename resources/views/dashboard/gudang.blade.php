@extends('layouts.app')
@section('title', 'Pesanan Disiapkan')
@section('content')
  <h1 class="h2 mb-1">Pesanan untuk Disiapkan</h1>
  <p class="text-secondary mb-6">Ketuk pesanan untuk melihat daftar barang dan ukuran potong. Pesanan siap antar: {{ $siapAntar }}.</p>

  @foreach ([['Perlu disiapkan / dipotong', $perluDisiapkan, 'btn-primary'], ['Perlu dicocokkan dengan nota lalu dimuat', $perluDicek, 'btn-success']] as [$judul, $daftar, $tombol])
    <h4 class="mb-3">{{ $judul }} ({{ $daftar->count() }})</h4>
    <div class="row g-4 mb-6">
      @forelse ($daftar as $o)
        <div class="col-xl-4 col-md-6">
          <a href="{{ route('gudang.pesanan.show', $o) }}" class="card card-lg text-decoration-none h-100">
            <div class="card-body">
              <div class="fs-4 fw-bold">{{ $o->nomor_nota }}</div>
              <div class="fs-5">{{ $o->customer->nama ?? '-' }}</div>
              <div class="text-secondary mb-3">{{ $o->items_count }} jenis barang · {{ \App\Models\Order::WILAYAH[$o->wilayah] }}</div>
              <span class="btn {{ $tombol }} btn-lg w-100">Buka</span>
            </div>
          </a>
        </div>
      @empty
        <div class="col-12"><div class="alert alert-light mb-0">Tidak ada.</div></div>
      @endforelse
    </div>
  @endforeach
@endsection
