@extends('layouts.app')
@section('title', 'Detail Pelanggan')
@section('content')
  <a href="{{ route('staf.pelanggan.index') }}" class="text-secondary">&larr; Kembali</a>
  <div class="d-flex justify-content-between align-items-start flex-wrap gap-3 mt-2 mb-6">
    <div>
      <h1 class="h2 mb-1">{{ $customer->nama }} @if ($customer->is_langganan)<span class="badge bg-warning text-dark fs-6">⭐ Langganan</span>@endif</h1>
      <div class="text-secondary">{{ $customer->telepon ?? 'Tanpa telepon' }} · {{ \App\Models\Order::WILAYAH[$customer->wilayah] }}@if ($customer->kota) · {{ $customer->kota }}@endif</div>
      @if ($customer->alamat)<div class="text-secondary">{{ $customer->alamat }}</div>@endif
    </div>
    <div class="d-flex gap-2">
      <a href="{{ route('staf.pesanan.create', ['pelanggan' => $customer->id]) }}" class="btn btn-primary">+ Pesanan Baru</a>
      <a href="{{ route('staf.pelanggan.edit', $customer) }}" class="btn btn-outline-primary">Edit</a>
      <a href="{{ route('staf.bon.show', $customer) }}" class="btn btn-outline-danger">Saldo bon: @rupiah($saldoBon)</a>
    </div>
  </div>
  <div class="card card-lg"><div class="card-body">
    <h5 class="mb-4">Riwayat Pesanan</h5>
    @include('partials.order-table', ['orders' => $orders, 'rp' => 'staf.pesanan'])
  </div></div>
@endsection
