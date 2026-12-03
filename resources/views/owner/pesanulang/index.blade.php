@extends('layouts.app')
@section('title', 'Pesan Ulang')
@section('content')
  <h1 class="h2 mb-1">Pesan Ulang ke Pemasok</h1>
  <p class="text-secondary mb-6">Daftar barang yang stoknya sudah di bawah batas minimum, jadi tidak perlu mengandalkan ingatan.</p>

  <form method="POST" action="{{ route('owner.pesanulang.store') }}">
    @csrf
    <div class="card card-lg mb-6"><div class="card-body">
      <h5 class="mb-3">Barang Menipis / Kosong ({{ $menipis->count() }})</h5>
      <div class="table-responsive">
        <table class="table align-middle mb-0">
          <thead><tr><th></th><th>Barang</th><th class="text-end">Stok</th><th class="text-end">Minimum</th><th>Status</th><th style="width:150px">Jumlah pesan</th></tr></thead>
          <tbody>
            @forelse ($menipis as $p)
              @php $saran = max(($p->stok_minimum * 2) - $p->stok, 1); @endphp
              <tr>
                <td><input type="checkbox" class="form-check-input" name="pilih[]" value="{{ $p->id }}"></td>
                <td>{{ $p->label() }} <span class="small text-secondary">/ {{ $p->satuan }}</span></td>
                <td class="text-end">@qty($p->stok)</td>
                <td class="text-end">@qty($p->stok_minimum)</td>
                <td><span class="badge {{ $p->ketersediaanBadge() }}">{{ $p->ketersediaanLabel() }}</span></td>
                <td><input type="number" name="jumlah[{{ $p->id }}]" step="0.01" min="0.01" value="{{ $saran }}" class="form-control form-control-sm"></td>
              </tr>
            @empty
              <tr><td colspan="6" class="text-center text-secondary py-5">Semua stok masih di atas batas minimum.</td></tr>
            @endforelse
          </tbody>
        </table>
      </div>
    </div></div>

    @if ($menipis->count())
      <div class="card card-lg mb-6"><div class="card-body">
        <div class="row g-3 align-items-end">
          <div class="col-md-4"><label class="form-label">Pemasok</label>
            <select name="supplier_id" class="form-select" required>
              <option value="">-- pilih pemasok --</option>
              @foreach ($pemasok as $s)<option value="{{ $s->id }}">{{ $s->nama }}</option>@endforeach
            </select></div>
          <div class="col-md-5"><label class="form-label">Catatan</label><input type="text" name="catatan" class="form-control"></div>
          <div class="col-md-3"><button class="btn btn-primary w-100">Catat pesanan ke pemasok</button></div>
        </div>
        <div class="form-text mt-2">Jumlah pesan awal hanya saran (dua kali stok minimum dikurangi stok). Ubah sesuai kebutuhan.</div>
      </div></div>
    @endif
  </form>

  <div class="row g-6">
    <div class="col-lg-8">
      <div class="card card-lg"><div class="card-body">
        <h5 class="mb-3">Pesanan ke Pemasok</h5>
        <div class="table-responsive">
          <table class="table align-middle mb-0">
            <thead><tr><th>Tanggal</th><th>Pemasok</th><th>Barang</th><th>Status</th><th></th></tr></thead>
            <tbody>
              @forelse ($pesanan as $po)
                <tr>
                  <td>{{ $po->tanggal_pesan->format('d/m/Y') }}</td>
                  <td>{{ $po->supplier->nama }}</td>
                  <td>{{ $po->items->count() }} jenis @if ($po->items->where('tersedia', false)->count()) <span class="badge bg-danger">{{ $po->items->where('tersedia', false)->count() }} kosong di pemasok</span>@endif</td>
                  <td><span class="badge {{ $po->statusBadge() }}">{{ $po->statusLabel() }}</span></td>
                  <td class="text-end"><a href="{{ route('owner.pesanulang.show', $po) }}" class="btn btn-sm btn-outline-primary">Detail</a></td>
                </tr>
              @empty
                <tr><td colspan="5" class="text-secondary">Belum ada pesanan ke pemasok.</td></tr>
              @endforelse
            </tbody>
          </table>
        </div>
      </div></div>
    </div>
    <div class="col-lg-4">
      <div class="card card-lg"><div class="card-body">
        <h5 class="mb-3">Tambah Pemasok</h5>
        <form method="POST" action="{{ route('owner.pemasok.store') }}">
          @csrf
          <input type="text" name="nama" class="form-control mb-2" placeholder="Nama pemasok" required>
          <input type="text" name="telepon" class="form-control mb-2" placeholder="Telepon">
          <input type="text" name="catatan" class="form-control mb-3" placeholder="Catatan">
          <button class="btn btn-outline-primary w-100">Simpan pemasok</button>
        </form>
        @if ($pemasok->count())<hr><div class="small text-secondary">Pemasok: {{ $pemasok->pluck('nama')->implode(', ') }}</div>@endif
      </div></div>
    </div>
  </div>
@endsection
