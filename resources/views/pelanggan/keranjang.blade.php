@extends('layouts.app')
@section('title', 'Keranjang')
@section('content')
  <div class="d-flex justify-content-between align-items-center flex-wrap gap-3 mb-6">
    <div>
      <h1 class="h2 mb-1">Keranjang</h1>
      <p class="text-secondary mb-0">Barang yang Anda tampung. Atur jumlahnya, lalu lanjut untuk mengirim pesanan.</p>
    </div>
    <a href="{{ route('pelanggan.katalog') }}" class="btn btn-outline-primary">&larr; Lanjut belanja</a>
  </div>

  @if ($items->isEmpty())
    <div class="card card-lg"><div class="card-body text-center py-8">
      <i class="ti ti-shopping-cart fs-1 text-secondary"></i>
      <h5 class="mt-3">Keranjang masih kosong</h5>
      <p class="text-secondary">Pilih barang di katalog, lalu tekan "Tambah ke Keranjang".</p>
      <a href="{{ route('pelanggan.katalog') }}" class="btn btn-primary">Lihat Katalog</a>
    </div></div>
  @else
    <div class="row g-6">
      <div class="col-lg-8">
        @foreach ($items as $i)
          @php $p = $i->product; @endphp
          <div class="card card-lg mb-3"><div class="card-body">
            <div class="d-flex gap-3 flex-wrap flex-md-nowrap align-items-center">
              @if ($p->foto)
                <img src="{{ asset('storage/'.$p->foto) }}" alt="{{ $p->name }}" class="rounded flex-shrink-0" style="width:96px;height:96px;object-fit:cover">
              @else
                <div class="rounded bg-light text-secondary d-flex align-items-center justify-content-center flex-shrink-0" style="width:96px;height:96px"><i class="ti ti-photo fs-1"></i></div>
              @endif

              <div class="flex-grow-1">
                <span class="badge bg-secondary-subtle text-secondary mb-1">{{ $p->jenis }}</span>
                <h5 class="mb-1">{{ $p->name }}</h5>
                <div class="small text-secondary">{{ $p->varian() ?: 'Ukuran standar' }}</div>
                @if ($p->kegunaan)<div class="small">Untuk: {{ $p->kegunaan }}</div>@endif
                <div class="fw-semibold mt-1">@rupiah($p->priceFor($customer)) <span class="fw-normal text-secondary">/ {{ $p->satuan }}</span></div>
              </div>

              <div class="text-md-end">
                <form method="POST" action="{{ route('pelanggan.keranjang.update', $i) }}" class="d-flex gap-2 mb-2">
                  @csrf @method('PATCH')
                  <input type="number" name="jumlah" min="0.01" step="0.01" value="{{ $i->jumlah }}" class="form-control form-control-sm" style="width:90px" aria-label="Jumlah">
                  <button class="btn btn-sm btn-outline-primary">Ubah</button>
                </form>
                <div class="fw-bold mb-2">@rupiah(round($p->priceFor($customer) * $i->jumlah))</div>
                <form method="POST" action="{{ route('pelanggan.keranjang.destroy', $i) }}">
                  @csrf @method('DELETE')
                  <button class="btn btn-sm btn-link text-danger p-0"><i class="ti ti-trash"></i> Hapus</button>
                </form>
              </div>
            </div>
          </div></div>
        @endforeach
      </div>

      <div class="col-lg-4">
        <div class="card card-lg"><div class="card-body">
          <h5 class="mb-3">Ringkasan</h5>
          <div class="d-flex justify-content-between mb-1"><span class="text-secondary">Jumlah jenis barang</span><span>{{ $items->count() }}</span></div>
          <div class="d-flex justify-content-between fs-5 fw-bold mb-4"><span>Perkiraan total</span><span>@rupiah($total)</span></div>
          <a href="{{ route('pelanggan.pesanan.create', ['dari' => 'keranjang']) }}" class="btn btn-primary btn-lg w-100">Lanjut Pesan</a>
          <p class="small text-secondary mt-3 mb-0">Di langkah berikutnya Anda mengisi alamat dan cara pembayaran (tunai, transfer, atau bon). Total akhir dikonfirmasi toko.</p>
        </div></div>
      </div>
    </div>
  @endif
@endsection
