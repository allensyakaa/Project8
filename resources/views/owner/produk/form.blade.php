@extends('layouts.app')
@section('title', $product->exists ? 'Edit Barang' : 'Tambah Barang')
@section('content')
  <h1 class="h2 mb-4">{{ $product->exists ? 'Edit Barang' : 'Tambah Barang' }}</h1>
  <div class="card card-lg" style="max-width:760px"><div class="card-body p-6">
    <form method="POST" enctype="multipart/form-data" action="{{ $product->exists ? route('owner.produk.update', $product) : route('owner.produk.store') }}">
      @csrf
      @if ($product->exists) @method('PUT') @endif

      <div class="row g-3 mb-3">
        <div class="col-md-6"><label class="form-label">Nama barang</label><input type="text" name="name" value="{{ old('name', $product->name) }}" class="form-control" placeholder="mis. Hollow 4x4" required></div>
        <div class="col-md-6"><label class="form-label">Jenis</label><input type="text" name="jenis" value="{{ old('jenis', $product->jenis) }}" class="form-control" placeholder="mis. Hollow, Siku, Kusen" required></div>
      </div>
      <div class="row g-3 mb-3">
        <div class="col-md-3"><label class="form-label">Tebal</label><input type="text" name="tebal" value="{{ old('tebal', $product->tebal) }}" class="form-control" placeholder="1,0 mm"></div>
        <div class="col-md-3"><label class="form-label">Panjang / ukuran</label><input type="text" name="panjang" value="{{ old('panjang', $product->panjang) }}" class="form-control" placeholder="6 m"></div>
        <div class="col-md-3"><label class="form-label">Warna</label><input type="text" name="warna" value="{{ old('warna', $product->warna) }}" class="form-control" placeholder="Silver / Hitam / Kayu"></div>
        <div class="col-md-3"><label class="form-label">Satuan</label>
          <select name="satuan" class="form-select">@foreach (\App\Models\Product::SATUAN as $s)<option value="{{ $s }}" @selected(old('satuan', $product->satuan) === $s)>{{ $s }}</option>@endforeach</select></div>
      </div>
      <div class="mb-3"><label class="form-label">Kegunaan / ciri (untuk pencarian pelanggan)</label>
        <input type="text" name="kegunaan" value="{{ old('kegunaan', $product->kegunaan) }}" class="form-control" placeholder="mis. jendela geser, kusen pintu, rangka kanopi"></div>
      <div class="mb-3"><label class="form-label">Foto barang</label><input type="file" name="foto" accept="image/*" class="form-control">
        @if ($product->foto)<div class="form-text">Sudah ada foto. Unggah lagi untuk mengganti.</div>@endif</div>

      <div class="row g-3 mb-3">
        <div class="col-md-4"><label class="form-label">Harga umum (Rp)</label><input type="number" name="price" min="0" value="{{ old('price', $product->price) }}" class="form-control" required></div>
        <div class="col-md-4"><label class="form-label">Harga langganan (Rp)</label><input type="number" name="price_langganan" min="0" value="{{ old('price_langganan', $product->price_langganan) }}" class="form-control" required></div>
        <div class="col-md-4"><label class="form-label">Harga modal (Rp)</label><input type="number" name="harga_modal" min="0" value="{{ old('harga_modal', $product->harga_modal) }}" class="form-control" required>
          <div class="form-text">Hanya terlihat pemilik.</div></div>
      </div>
      <div class="row g-3 mb-3">
        @unless ($product->exists)
          <div class="col-md-6"><label class="form-label">Stok awal</label><input type="number" name="stok" min="0" step="0.01" value="{{ old('stok', 0) }}" class="form-control" required></div>
        @endunless
        <div class="col-md-6"><label class="form-label">Stok minimum (batas peringatan menipis)</label><input type="number" name="stok_minimum" min="0" step="0.01" value="{{ old('stok_minimum', $product->stok_minimum ?? 0) }}" class="form-control" required></div>
      </div>
      @if ($product->exists)
        <p class="text-secondary small">Stok saat ini @qty($product->stok) {{ $product->satuan }}. Ubah stok lewat menu <a href="{{ route('owner.stok.index') }}">Stok</a> agar tercatat riwayatnya.</p>
      @endif
      <div class="form-check mb-4">
        <input class="form-check-input" type="checkbox" name="aktif" value="1" id="aktif" @checked(old('aktif', $product->aktif))>
        <label class="form-check-label" for="aktif">Tampilkan di katalog</label>
      </div>

      <button class="btn btn-primary" type="submit">Simpan</button>
      <a href="{{ route('owner.produk.index') }}" class="btn btn-light">Batal</a>
    </form>
  </div></div>
@endsection
