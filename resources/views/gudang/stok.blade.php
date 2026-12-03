@extends('layouts.app')
@section('title', 'Hitung Stok')
@section('content')
  <h1 class="h2 mb-1">Hitung Stok Gudang</h1>
  <p class="text-secondary mb-4">Isi hanya barang yang sudah Anda hitung. Selisih dengan catatan akan dikirim ke pemilik untuk ditinjau.</p>
  <form method="POST" action="{{ route('gudang.stok.simpan') }}">
    @csrf
    <div class="card card-lg mb-4"><div class="card-body">
      <div class="table-responsive">
        <table class="table align-middle mb-0 fs-5">
          <thead><tr><th>Barang</th><th class="text-end">Stok catatan</th><th style="width:200px">Hasil hitung</th></tr></thead>
          <tbody>
            @foreach ($products as $p)
              <tr>
                <td>{{ $p->label() }} <span class="small text-secondary">/ {{ $p->satuan }}</span></td>
                <td class="text-end">@qty($p->stok)</td>
                <td><input type="number" name="fisik[{{ $p->id }}]" step="0.01" min="0" inputmode="decimal" class="form-control form-control-lg"></td>
              </tr>
            @endforeach
          </tbody>
        </table>
      </div>
    </div></div>
    <button class="btn btn-primary btn-lg w-100 py-3 fs-4">Simpan hasil hitung</button>
  </form>
@endsection
