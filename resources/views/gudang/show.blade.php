@extends('layouts.app')
@section('title', 'Siapkan '.$order->nomor_nota)
@section('content')
  @php $semuaDicek = $order->items->every(fn ($i) => $i->dicek); @endphp
  <a href="{{ route('gudang.dashboard') }}" class="text-secondary fs-5">&larr; Kembali</a>
  <div class="d-flex justify-content-between flex-wrap gap-2 mt-2 mb-4">
    <div>
      <h1 class="mb-1">{{ $order->nomor_nota }}</h1>
      <div class="fs-4">{{ $order->customer->nama }} · {{ \App\Models\Order::WILAYAH[$order->wilayah] }}</div>
      @if ($order->catatan)<div class="fs-5 text-secondary">Catatan: {{ $order->catatan }}</div>@endif
    </div>
    <span class="badge {{ $order->statusBadge() }} fs-4 align-self-start">{{ $order->statusLabel() }}</span>
  </div>

  @foreach ($order->items as $i)
    <div class="card card-lg mb-3 {{ $order->status === 'disiapkan' && $i->dicek ? 'border-success' : '' }}">
      <div class="card-body d-flex justify-content-between align-items-center gap-3 flex-wrap">
        <div>
          <div class="fs-3 fw-bold">{{ $i->nama_barang }}</div>
          <div class="fs-2 text-primary fw-bold">@qty($i->jumlah) {{ $i->satuan }}</div>
          @if ($i->ukuran_potong)<div class="fs-4">✂ Potong: <strong>{{ $i->ukuran_potong }}</strong></div>@endif
        </div>
        @if ($order->status === 'disiapkan')
          <form method="POST" action="{{ route('gudang.item.cek', $i) }}">
            @csrf
            <button class="btn {{ $i->dicek ? 'btn-success' : 'btn-outline-secondary' }} btn-lg px-5 py-3 fs-4">
              {{ $i->dicek ? '✔ Sesuai nota' : 'Centang jika sesuai' }}
            </button>
          </form>
        @endif
      </div>
    </div>
  @endforeach

  <div class="mt-4">
    @if ($order->status === 'menunggu_disiapkan')
      <form method="POST" action="{{ route('gudang.pesanan.siap', $order) }}">
        @csrf
        <button class="btn btn-primary btn-lg w-100 py-3 fs-3">Selesai disiapkan / dipotong</button>
      </form>
    @elseif ($order->status === 'disiapkan')
      <form method="POST" action="{{ route('gudang.pesanan.muat', $order) }}">
        @csrf
        <button class="btn btn-success btn-lg w-100 py-3 fs-3" @disabled(! $semuaDicek)>Dimuat ke mobil</button>
      </form>
      @unless ($semuaDicek)<div class="text-center text-secondary mt-2">Centang semua barang dulu sebelum dimuat.</div>@endunless
    @else
      <div class="alert alert-success fs-4 mb-0">Pesanan sudah dimuat. Menunggu sopir.</div>
    @endif
  </div>
@endsection
