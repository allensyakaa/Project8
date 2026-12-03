@extends('layouts.app')
@section('title', 'Bon Pelanggan')
@section('content')
  <h1 class="h2 mb-1">Bon Pelanggan</h1>
  <p class="text-secondary mb-6">Dihitung otomatis dari nota yang belum lunas. Total bon: <strong>@rupiah($totalBon)</strong></p>
  <div class="card card-lg"><div class="card-body">
    <div class="table-responsive">
      <table class="table table-hover align-middle mb-0">
        <thead><tr><th>Pelanggan</th><th>Nota belum lunas</th><th>Lewat jatuh tempo</th><th class="text-end">Saldo bon</th><th></th></tr></thead>
        <tbody>
          @forelse ($pelanggan as $c)
            <tr>
              <td>{{ $c->nama }}@if ($c->is_langganan) <span class="badge bg-warning text-dark">⭐</span>@endif</td>
              <td>{{ $c->jumlah_nota }}</td>
              <td>@if ($c->terlambat)<span class="badge bg-danger">{{ $c->terlambat }} nota</span>@else - @endif</td>
              <td class="text-end fw-semibold">@rupiah($c->saldo)</td>
              <td class="text-end"><a href="{{ route('staf.bon.show', $c) }}" class="btn btn-sm btn-primary">Rincian / Bayar</a></td>
            </tr>
          @empty
            <tr><td colspan="5" class="text-center text-secondary py-5">Tidak ada bon yang belum lunas.</td></tr>
          @endforelse
        </tbody>
      </table>
    </div>
  </div></div>
@endsection
