@extends('layouts.app')
@section('title', 'Dashboard Pemilik')
@section('content')
  <h1 class="h2 mb-1">Dashboard Pemilik</h1>
  <p class="text-secondary mb-6">Ringkasan toko, {{ auth()->user()->name }}.</p>

  <div class="row g-6 mb-6">
    @include('partials.stat-card', ['icon' => 'ti-home', 'label' => 'Pesanan dalam kota', 'value' => $dalamKota])
    @include('partials.stat-card', ['icon' => 'ti-truck', 'label' => 'Pesanan luar kota', 'value' => $luarKota])
    @include('partials.stat-card', ['icon' => 'ti-clock', 'label' => 'Menunggu konfirmasi', 'value' => $menungguKonfirmasi])
    @include('partials.stat-card', ['icon' => 'ti-notebook', 'label' => 'Total bon belum lunas', 'value' => 'Rp '.number_format($totalBon, 0, ',', '.')])
  </div>
  <div class="row g-6 mb-6">
    @include('partials.stat-card', ['icon' => 'ti-chart-bar', 'label' => 'Penjualan bulan ini', 'value' => 'Rp '.number_format($penjualanBulanIni, 0, ',', '.')])
    @include('partials.stat-card', ['icon' => 'ti-chart-line', 'label' => 'Penjualan bulan lalu', 'value' => 'Rp '.number_format($penjualanBulanLalu, 0, ',', '.')])
    @include('partials.stat-card', ['icon' => 'ti-alert-triangle', 'label' => 'Barang menipis / kosong', 'value' => $barangMenipis])
    @include('partials.stat-card', ['icon' => 'ti-box', 'label' => 'Selisih stok perlu ditinjau', 'value' => $selisihMenunggu])
  </div>
  <div class="row g-6 mb-6">
    @include('partials.stat-card', ['icon' => 'ti-packages', 'label' => 'Jumlah barang', 'value' => $productCount])
    @include('partials.stat-card', ['icon' => 'ti-users', 'label' => 'Jumlah kasir', 'value' => $kasirCount])
    @include('partials.stat-card', ['icon' => 'ti-user-circle', 'label' => 'Pelanggan beraplikasi', 'value' => $pelangganCount])
  </div>

  <div class="card card-lg"><div class="card-body">
    <h5 class="mb-4">Perlu Dikonfirmasi</h5>
    @include('partials.order-table', ['orders' => $perluKonfirmasi, 'rp' => 'staf.pesanan', 'tanpaBayar' => true])
  </div></div>
@endsection
