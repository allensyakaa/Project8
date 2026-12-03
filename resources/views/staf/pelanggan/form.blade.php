@extends('layouts.app')
@section('title', $customer->exists ? 'Edit Pelanggan' : 'Tambah Pelanggan')
@section('content')
  <h1 class="h2 mb-4">{{ $customer->exists ? 'Edit Pelanggan' : 'Tambah Pelanggan' }}</h1>
  <div class="card card-lg" style="max-width:640px"><div class="card-body p-6">
    <form method="POST" action="{{ $customer->exists ? route('staf.pelanggan.update', $customer) : route('staf.pelanggan.store') }}">
      @csrf
      @if ($customer->exists) @method('PUT') @endif
      <div class="mb-3"><label class="form-label">Nama</label><input type="text" name="nama" value="{{ old('nama', $customer->nama) }}" class="form-control" required></div>
      <div class="mb-3"><label class="form-label">Telepon / WhatsApp</label><input type="text" name="telepon" value="{{ old('telepon', $customer->telepon) }}" class="form-control"></div>
      <div class="mb-3"><label class="form-label">Alamat</label><textarea name="alamat" rows="2" class="form-control">{{ old('alamat', $customer->alamat) }}</textarea></div>
      <div class="row g-3 mb-3">
        <div class="col-md-6"><label class="form-label">Wilayah</label>
          <select name="wilayah" class="form-select">@foreach (\App\Models\Order::WILAYAH as $k => $v)<option value="{{ $k }}" @selected(old('wilayah', $customer->wilayah) === $k)>{{ $v }}</option>@endforeach</select></div>
        <div class="col-md-6"><label class="form-label">Kota (mis. Dumai)</label><input type="text" name="kota" value="{{ old('kota', $customer->kota) }}" class="form-control"></div>
      </div>
      @if (auth()->user()->isOwner())
        <div class="form-check mb-4">
          <input class="form-check-input" type="checkbox" name="is_langganan" value="1" id="lg" @checked(old('is_langganan', $customer->is_langganan))>
          <label class="form-check-label" for="lg">Pelanggan langganan (mendapat harga langganan)</label>
        </div>
      @endif
      <button class="btn btn-primary">Simpan</button>
      <a href="{{ route('staf.pelanggan.index') }}" class="btn btn-light">Batal</a>
    </form>
  </div></div>
@endsection
