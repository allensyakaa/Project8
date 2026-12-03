@extends('layouts.app')
@section('title', 'Dashboard Pelanggan')
@section('content')
  <div class="d-flex justify-content-between align-items-center flex-wrap gap-3 mb-6">
    <div>
      <h1 class="h2 mb-1">Halo, {{ auth()->user()->name }} 👋</h1>
      @if ($customer->is_langganan)
        <span class="badge bg-warning text-dark">⭐ Pelanggan Langganan</span>
      @endif
      <p class="text-secondary mb-0">Cari barang di katalog, lalu buat pesanan.</p>
    </div>
    <div class="d-flex gap-2">
      <a href="{{ route('pelanggan.katalog') }}" class="btn btn-outline-primary">Katalog Barang</a>
      <a href="{{ route('pelanggan.pesanan.create') }}" class="btn btn-primary">+ Buat Pesanan</a>
    </div>
  </div>

  <div class="row g-6 mb-6">
    @include('partials.stat-card', ['icon' => 'ti-truck', 'label' => 'Pesanan berjalan', 'value' => $pesananAktif->count()])
    @include('partials.stat-card', ['icon' => 'ti-notebook', 'label' => 'Saldo bon', 'value' => 'Rp '.number_format($saldoBon, 0, ',', '.')])
  </div>

  <div class="card card-lg mb-6"><div class="card-body">
    <h5 class="mb-4">Pesanan Berjalan</h5>
    @include('partials.order-table', ['orders' => $pesananAktif, 'rp' => 'pelanggan.pesanan', 'tanpaBayar' => true, 'tanpaStatus' => true])
  </div></div>

  <div class="card card-lg"><div class="card-body">
    <div class="d-flex justify-content-between mb-4">
      <h5 class="mb-0">Riwayat Terakhir</h5>
      <a href="{{ route('pelanggan.pesanan.index') }}">Lihat semua</a>
    </div>
    @include('partials.order-table', ['orders' => $riwayat, 'rp' => 'pelanggan.pesanan', 'tanpaBayar' => true, 'tanpaStatus' => true])
  </div></div>
@endsection
