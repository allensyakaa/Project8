@extends('layouts.app')
@section('title', 'Daftar Pesanan')
@section('content')
  <div class="d-flex justify-content-between align-items-center mb-4">
    <h1 class="h2 mb-0">{{ $staf ? 'Daftar Pesanan' : 'Pesanan Saya' }}</h1>
    <a href="{{ route($rp.'.create') }}" class="btn btn-primary">+ {{ $staf ? 'Catat Pesanan' : 'Buat Pesanan' }}</a>
  </div>

  @if ($staf)
    <form method="GET" class="row g-2 mb-4">
      <div class="col-md-4"><input type="search" name="q" value="{{ request('q') }}" class="form-control" placeholder="Nomor nota atau nama pelanggan"></div>
      <div class="col-md-3">
        <select name="status" class="form-select">
          <option value="">Semua status</option>
          @foreach (\App\Models\Order::STATUS as $k => $v)<option value="{{ $k }}" @selected(request('status') === $k)>{{ $v[0] }}</option>@endforeach
        </select>
      </div>
      <div class="col-md-3">
        <select name="sumber" class="form-select">
          <option value="">Semua sumber</option>
          @foreach (\App\Models\Order::SUMBER as $k => $v)<option value="{{ $k }}" @selected(request('sumber') === $k)>{{ $v }}</option>@endforeach
        </select>
      </div>
      <div class="col-md-2"><button class="btn btn-outline-primary w-100">Filter</button></div>
    </form>
  @endif

  <div class="card card-lg"><div class="card-body">
    @include('partials.order-table', ['orders' => $orders, 'rp' => $rp, 'tanpaStatus' => ! $staf])
    @if ($staf)<div class="mt-4">{{ $orders->links() }}</div>@endif
  </div></div>
@endsection
