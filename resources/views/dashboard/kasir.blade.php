@extends('layouts.app')
@section('title', 'Dashboard Kasir')
@section('content')
  <div class="d-flex justify-content-between align-items-center flex-wrap gap-3 mb-6">
    <div>
      <h1 class="h2 mb-1">Dashboard Kasir</h1>
      <p class="text-secondary mb-0">Halo {{ auth()->user()->name }}, siap melayani hari ini.</p>
    </div>
    <a href="{{ route('staf.pesanan.create') }}" class="btn btn-primary btn-lg">+ Catat Pesanan</a>
  </div>

  <div class="row g-6 mb-6">
    @include('partials.stat-card', ['icon' => 'ti-clock', 'label' => 'Menunggu konfirmasi', 'value' => $menungguKonfirmasi])
    @include('partials.stat-card', ['icon' => 'ti-receipt', 'label' => 'Pesanan hari ini', 'value' => $pesananHariIni])
    @include('partials.stat-card', ['icon' => 'ti-notebook', 'label' => 'Nota belum lunas', 'value' => $notaBelumLunas])
    @include('partials.stat-card', ['icon' => 'ti-alert-triangle', 'label' => 'Barang kosong / terbatas', 'value' => $barangKosong.' / '.$barangTerbatas])
  </div>

  <div class="card card-lg mb-6"><div class="card-body">
    <h5 class="mb-4">Perlu Dikonfirmasi</h5>
    @include('partials.order-table', ['orders' => $perluKonfirmasi, 'rp' => 'staf.pesanan', 'tanpaBayar' => true])
  </div></div>

  <div class="card card-lg"><div class="card-body">
    <h5 class="mb-4">Pesanan Terbaru</h5>
    @include('partials.order-table', ['orders' => $terbaru, 'rp' => 'staf.pesanan'])
  </div></div>
@endsection
