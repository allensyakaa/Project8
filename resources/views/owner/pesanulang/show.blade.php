@extends('layouts.app')
@section('title', 'Pesanan Pemasok')
@section('content')
  <a href="{{ route('owner.pesanulang.index') }}" class="text-secondary">&larr; Pesan ulang</a>
  <h1 class="h2 mt-2 mb-1">Pesanan ke {{ $po->supplier->nama }} <span class="badge {{ $po->statusBadge() }} fs-6">{{ $po->statusLabel() }}</span></h1>
  <p class="text-secondary mb-6">Dipesan {{ $po->tanggal_pesan->format('d/m/Y') }}@if ($po->supplier->telepon) · {{ $po->supplier->telepon }}@endif @if ($po->catatan) · {{ $po->catatan }}@endif</p>

  <form method="POST" action="{{ route('owner.pesanulang.terima', $po) }}">
    @csrf
    <div class="card card-lg mb-6"><div class="card-body">
      <div class="table-responsive">
        <table class="table align-middle mb-0">
          <thead><tr><th>Barang</th><th class="text-end">Dipesan</th><th style="width:160px">Diterima</th><th>Kosong di pemasok</th></tr></thead>
          <tbody>
            @foreach ($po->items as $i)
              <tr>
                <td>{{ $i->product->label() }} <span class="small text-secondary">/ {{ $i->product->satuan }}</span></td>
                <td class="text-end">@qty($i->jumlah_pesan)</td>
                @if ($po->status === 'dipesan')
                  <td><input type="number" name="diterima[{{ $i->id }}]" step="0.01" min="0" value="{{ $i->jumlah_pesan }}" class="form-control form-control-sm"></td>
                  <td><input type="checkbox" class="form-check-input" name="kosong[{{ $i->id }}]" value="1"></td>
                @else
                  <td>@qty($i->jumlah_diterima)</td>
                  <td>@if (! $i->tersedia)<span class="badge bg-danger">Kosong di pemasok</span>@endif</td>
                @endif
              </tr>
            @endforeach
          </tbody>
        </table>
      </div>
    </div></div>
    @if ($po->status === 'dipesan')
      <button class="btn btn-primary">Catat penerimaan (stok bertambah)</button>
      <span class="text-secondary small ms-2">Barang yang kosong di pemasok bisa dipesan ulang ke pemasok lain dari halaman Pesan Ulang.</span>
    @endif
  </form>
@endsection
