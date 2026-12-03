@extends('layouts.app')
@section('title', 'Antaran '.$order->nomor_nota)
@section('content')
  <a href="{{ route('sopir.dashboard') }}" class="text-secondary fs-5">&larr; Kembali</a>
  <div class="d-flex justify-content-between flex-wrap gap-2 mt-2 mb-4">
    <div>
      <h1 class="mb-1">{{ $order->nomor_nota }}</h1>
      <div class="fs-4 fw-semibold">{{ $order->customer->nama }}</div>
    </div>
    <span class="badge {{ $order->statusBadge() }} fs-4 align-self-start">{{ $order->statusLabel() }}</span>
  </div>

  <div class="card card-lg mb-4"><div class="card-body fs-5">
    <div class="text-secondary small">Tujuan ({{ \App\Models\Order::WILAYAH[$order->wilayah] }})</div>
    <div class="mb-3 fw-semibold">{{ $order->alamat }}</div>
    @if ($order->customer->telepon)
      <a href="tel:{{ $order->customer->telepon }}" class="btn btn-outline-primary btn-lg w-100"><i class="ti ti-phone"></i> Telepon {{ $order->customer->telepon }}</a>
    @endif
    @if ($order->perkiraan_antar)<div class="mt-3 text-secondary">Perkiraan antar: {{ $order->perkiraan_antar->format('d/m/Y') }}</div>@endif
  </div></div>

  <div class="card card-lg mb-4"><div class="card-body">
    <h5 class="mb-3">Barang untuk dicocokkan dengan nota</h5>
    <ul class="list-group list-group-flush fs-5">
      @foreach ($order->items as $i)
        <li class="list-group-item px-0">{{ $i->nama_barang }} <strong>@qty($i->jumlah) {{ $i->satuan }}</strong>@if ($i->ukuran_potong) <span class="text-secondary">(potong {{ $i->ukuran_potong }})</span>@endif</li>
      @endforeach
    </ul>
  </div></div>

  @if ($order->status === 'dimuat')
    <form method="POST" action="{{ route('sopir.antaran.mulai', $order) }}">
      @csrf
      <button class="btn btn-primary btn-lg w-100 py-3 fs-3">Mulai antar</button>
    </form>
  @elseif ($order->status === 'diantar')
    <div class="card card-lg border-success"><div class="card-body">
      <h5 class="mb-3">Konfirmasi barang diterima</h5>
      <form method="POST" action="{{ route('sopir.antaran.terima', $order) }}" enctype="multipart/form-data">
        @csrf
        <label class="form-label">Nama penerima</label>
        <input type="text" name="penerima" value="{{ old('penerima', $order->customer->nama) }}" class="form-control form-control-lg mb-3" required>
        <label class="form-label">Foto bukti terima (opsional)</label>
        <input type="file" name="bukti_terima" accept="image/*" capture="environment" class="form-control mb-3">
        <div class="form-check mb-2 fs-5">
          <input class="form-check-input" type="checkbox" name="ada_selisih" value="1" id="adaSelisih">
          <label class="form-check-label" for="adaSelisih">Ada barang kurang / rusak / tidak sesuai</label>
        </div>
        <textarea name="catatan_selisih" rows="2" class="form-control mb-3" placeholder="Jelaskan selisihnya (wajib jika dicentang)"></textarea>
        <button class="btn btn-success btn-lg w-100 py-3 fs-3">Barang sudah diterima</button>
      </form>
    </div></div>
  @else
    <div class="alert alert-success fs-5">Diterima oleh {{ $order->penerima ?? '-' }} pada {{ $order->diterima_at?->format('d/m/Y H:i') }}.</div>
    @if ($order->ada_selisih)<div class="alert alert-danger" style="white-space:pre-line">{{ $order->catatan_selisih }}</div>@endif
  @endif
@endsection
