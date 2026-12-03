@extends('layouts.app')
@section('title', 'Daftar Antaran')
@section('content')
  <h1 class="h2 mb-1">Daftar Antaran</h1>
  <p class="text-secondary mb-6">Selesai hari ini: {{ $selesaiHariIni }} antaran.</p>

  @foreach ([['Sedang saya antar', $sedangDiantar, 'btn-success', 'Konfirmasi penerimaan'], ['Siap diantar (sudah dimuat)', $siapAntar, 'btn-primary', 'Buka']] as [$judul, $daftar, $tombol, $teks])
    <h4 class="mb-3">{{ $judul }} ({{ $daftar->count() }})</h4>
    <div class="row g-4 mb-6">
      @forelse ($daftar as $o)
        <div class="col-xl-4 col-md-6">
          <a href="{{ route('sopir.antaran.show', $o) }}" class="card card-lg text-decoration-none h-100">
            <div class="card-body">
              <div class="fs-4 fw-bold">{{ $o->nomor_nota }}</div>
              <div class="fs-5">{{ $o->customer->nama ?? '-' }}</div>
              <div class="mb-1">{{ $o->alamat }}</div>
              <div class="text-secondary mb-3">{{ \App\Models\Order::WILAYAH[$o->wilayah] }}</div>
              <span class="btn {{ $tombol }} btn-lg w-100">{{ $teks }}</span>
            </div>
          </a>
        </div>
      @empty
        <div class="col-12"><div class="alert alert-light mb-0">Tidak ada.</div></div>
      @endforelse
    </div>
  @endforeach
@endsection
