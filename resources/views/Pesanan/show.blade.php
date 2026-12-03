@extends('layouts.app')
@section('title', 'Pesanan '.$order->nomor_nota)
@section('content')
  @php
    $c = $order->customer;
    $berlaku = in_array($order->status, \App\Models\Order::STATUS_BERLAKU, true);
    $ringkasan = "Pesanan {$order->nomor_nota} untuk {$c->nama}:\n"
      .$order->items->map(fn ($i) => '- '.$i->nama_barang.' '.rtrim(rtrim(number_format($i->jumlah, 2, ',', '.'), '0'), ',').' '.$i->satuan.' = Rp '.number_format($i->subtotal, 0, ',', '.'))->implode("\n")
      ."\nTotal: Rp ".number_format($order->total_harga, 0, ',', '.')."\nDiantar ke: {$order->alamat}";
  @endphp

  <div class="d-flex justify-content-end align-items-start flex-wrap gap-3 mb-6">
    <div class="d-flex gap-2 flex-wrap">
      <a href="{{ route($rp.'.nota', $order) }}" target="_blank" class="btn btn-outline-primary"><i class="ti ti-printer"></i> Cetak nota</a>
      @if ($staf && $c->nomorWa())
        <a href="https://wa.me/{{ $c->nomorWa() }}?text={{ rawurlencode($ringkasan) }}" target="_blank" class="btn btn-outline-success"><i class="ti ti-brand-whatsapp"></i> Kirim lewat WhatsApp</a>
      @endif
      <a href="{{ route($rp.'.create', ['ulang' => $order->id]) }}" class="btn btn-light">Pesan lagi</a>
    </div>
  </div>

  {{-- Ringkasan untuk dikonfirmasi pelanggan (ID-A4) --}}
  @if ($staf && $order->status === 'menunggu_konfirmasi')
    <div class="card card-lg border-warning mb-6"><div class="card-body">
      <h5 class="mb-2">Konfirmasikan ke pelanggan</h5>
      <p class="text-secondary">Bacakan atau kirim ringkasan ini. Setelah pelanggan setuju, konfirmasi agar nota resmi terbit dan stok berkurang.</p>
      <pre class="bg-light p-3 rounded mb-4" style="white-space:pre-wrap">{{ $ringkasan }}</pre>
      <div class="d-flex flex-wrap gap-2 align-items-end">
        <form method="POST" action="{{ route('staf.pesanan.konfirmasi', $order) }}" class="d-flex gap-2 align-items-end">
          @csrf
          <div>
            <label class="form-label small mb-1">Perkiraan antar (opsional)</label>
            <input type="date" name="perkiraan_antar" value="{{ $order->perkiraan_antar?->format('Y-m-d') }}" class="form-control">
          </div>
          <button class="btn btn-success">Konfirmasi &amp; terbitkan nota</button>
        </form>
        <form method="POST" action="{{ route('staf.pesanan.batal', $order) }}" onsubmit="return confirm('Batalkan pesanan ini?')">
          @csrf
          <button class="btn btn-outline-danger">Batalkan</button>
        </form>
      </div>
    </div></div>
  @endif

  <div class="row g-6">
    <div class="col-lg-8">
      <div class="card card-lg mb-6"><div class="card-body">
        <h5 class="mb-3">Barang Dipesan</h5>
        <div class="table-responsive">
          <table class="table align-middle mb-0">
            <thead><tr><th>Barang</th><th>Jumlah</th><th class="text-end">Harga</th><th class="text-end">Subtotal</th></tr></thead>
            <tbody>
              @foreach ($order->items as $i)
                <tr>
                  <td>{{ $i->nama_barang }}@if ($i->ukuran_potong)<div class="small text-secondary">Potong: {{ $i->ukuran_potong }}</div>@endif</td>
                  <td>@qty($i->jumlah) {{ $i->satuan }}</td>
                  <td class="text-end">@rupiah($i->harga_satuan)</td>
                  <td class="text-end">@rupiah($i->subtotal)</td>
                </tr>
              @endforeach
            </tbody>
            <tfoot>
              <tr><th colspan="3" class="text-end">Total</th><th class="text-end">@rupiah($order->total_harga)</th></tr>
              @if ($berlaku)
                <tr><td colspan="3" class="text-end">Sudah dibayar</td><td class="text-end">@rupiah($order->total_dibayar)</td></tr>
                <tr><th colspan="3" class="text-end">Sisa tagihan</th><th class="text-end {{ $order->sisa() > 0 ? 'text-danger' : 'text-success' }}">@rupiah($order->sisa())</th></tr>
              @endif
            </tfoot>
          </table>
        </div>
      </div></div>

      {{-- Pembayaran (F-05, F-06) --}}
      @if ($berlaku)
        <div class="card card-lg mb-6"><div class="card-body">
          <h5 class="mb-3">Pembayaran</h5>
          @if ($order->bukti_pembayaran)
            <p class="small">Bukti dari pelanggan: <a href="{{ asset('storage/'.$order->bukti_pembayaran) }}" target="_blank">lihat foto</a></p>
          @endif
          <div class="table-responsive mb-3">
            <table class="table table-sm mb-0">
              <thead><tr><th>Tanggal</th><th>Metode</th><th class="text-end">Jumlah</th><th>Dicatat oleh</th><th></th></tr></thead>
              <tbody>
                @forelse ($order->payments as $p)
                  <tr>
                    <td>{{ $p->tanggal->format('d/m/Y') }}</td>
                    <td>{{ $p->metodeLabel() }}@if ($p->catatan) <span class="text-secondary small">· {{ $p->catatan }}</span>@endif</td>
                    <td class="text-end">@rupiah($p->jumlah)</td>
                    <td>{{ $p->pencatat->name ?? '-' }}</td>
                    <td>@if ($p->bukti)<a href="{{ asset('storage/'.$p->bukti) }}" target="_blank">bukti</a>@endif</td>
                  </tr>
                @empty
                  <tr><td colspan="5" class="text-secondary">Belum ada pembayaran. Rencana: {{ $order->metodeLabel() }}.</td></tr>
                @endforelse
              </tbody>
            </table>
          </div>
          @if ($staf && $order->sisa() > 0)
            <form method="POST" action="{{ route('staf.pesanan.bayar', $order) }}" enctype="multipart/form-data" class="row g-2 align-items-end">
              @csrf
              <div class="col-md-3"><label class="form-label small mb-1">Jumlah (Rp)</label><input type="number" name="jumlah" min="1" max="{{ $order->sisa() }}" value="{{ $order->sisa() }}" class="form-control" required></div>
              <div class="col-md-3"><label class="form-label small mb-1">Metode</label>
                <select name="metode" class="form-select">@foreach (\App\Models\Order::METODE_BAYAR as $m)<option value="{{ $m }}">{{ \App\Models\Order::METODE[$m] }}</option>@endforeach</select></div>
              <div class="col-md-3"><label class="form-label small mb-1">Tanggal</label><input type="date" name="tanggal" value="{{ now()->format('Y-m-d') }}" class="form-control" required></div>
              <div class="col-md-3"><label class="form-label small mb-1">Bukti (opsional)</label><input type="file" name="bukti" accept="image/*" class="form-control"></div>
              <div class="col-md-9"><input type="text" name="catatan" class="form-control" placeholder="Catatan (opsional)"></div>
              <div class="col-md-3"><button class="btn btn-primary w-100">Catat pembayaran</button></div>
            </form>
          @endif
        </div></div>
      @endif

      {{-- Konfirmasi penerimaan dan selisih (F-08) --}}
      @if (! $staf && $order->status === 'diantar')
        <div class="card card-lg border-success mb-6"><div class="card-body">
          <h5 class="mb-2">Barang sudah sampai?</h5>
          <p class="text-secondary">Cocokkan barang dengan nota, lalu konfirmasi penerimaan.</p>
          <form method="POST" action="{{ route('pelanggan.pesanan.terima', $order) }}">
            @csrf
            <div class="form-check mb-2">
              <input class="form-check-input" type="checkbox" name="ada_selisih" value="1" id="adaSelisih">
              <label class="form-check-label" for="adaSelisih">Ada barang kurang / rusak / tidak sesuai</label>
            </div>
            <textarea name="catatan_selisih" rows="2" class="form-control mb-3" placeholder="Jelaskan selisihnya (wajib jika dicentang)"></textarea>
            <button class="btn btn-success">Barang sudah diterima</button>
          </form>
        </div></div>
      @endif

      @if ($order->ada_selisih)
        <div class="alert alert-danger"><strong>Ada selisih penerimaan:</strong><div style="white-space:pre-line">{{ $order->catatan_selisih }}</div></div>
      @endif
      @if ($staf && in_array($order->status, ['diantar', 'diterima'], true))
        <div class="card card-lg mb-6"><div class="card-body">
          <h5 class="mb-3">Catat selisih / kendala pengantaran</h5>
          <form method="POST" action="{{ route('staf.pesanan.selisih', $order) }}" class="d-flex gap-2">
            @csrf
            <input type="text" name="catatan_selisih" class="form-control" placeholder="mis. kurang 1 batang, penerima menolak karena penyok" required>
            <button class="btn btn-outline-danger">Catat</button>
          </form>
        </div></div>
      @endif
    </div>

    <div class="col-lg-4">
      <div class="card card-lg mb-6"><div class="card-body">
        <h5 class="mb-3">Pemesan</h5>
        <div class="fw-semibold">{{ $c->nama }} @if ($c->is_langganan)<span class="badge bg-warning text-dark">⭐ Langganan</span>@endif</div>
        @if ($c->telepon)<div>{{ $c->telepon }}</div>@endif
        <div class="text-secondary small mt-2">Sumber: {{ $order->sumberLabel() }}@if ($staf && $order->pembuat) · dicatat {{ $order->pembuat->name }}@endif</div>
        <hr>
        <div class="small text-secondary">Tujuan</div>
        <div>{{ \App\Models\Order::WILAYAH[$order->wilayah] }}</div>
        <div class="small text-secondary mt-2">Alamat</div>
        <div>{{ $order->alamat }}</div>
        @if ($order->catatan)<div class="small text-secondary mt-2">Catatan</div><div>{{ $order->catatan }}</div>@endif
        @if ($order->foto_ciri)<a href="{{ asset('storage/'.$order->foto_ciri) }}" target="_blank" class="small d-block mt-2">Lihat foto barang</a>@endif
        @if ($order->jatuh_tempo && $berlaku && $order->sisa() > 0)
          <hr><div class="small text-secondary">Jatuh tempo bon</div><div>{{ $order->jatuh_tempo->format('d/m/Y') }}</div>
        @endif
      </div></div>

      @if ($staf)
      <div class="card card-lg"><div class="card-body">
        <h5 class="mb-3">Status Pengantaran</h5>
        @if ($order->perkiraan_antar)<p class="small mb-3">Perkiraan antar: <strong>{{ $order->perkiraan_antar->format('d/m/Y') }}</strong></p>@endif
        <ul class="list-unstyled mb-0">
          @foreach ([['Dikonfirmasi', $order->dikonfirmasi_at], ['Disiapkan', $order->disiapkan_at], ['Dimuat ke mobil', $order->dimuat_at], ['Diantar', $order->diantar_at], ['Diterima', $order->diterima_at]] as [$label, $waktu])
            <li class="d-flex gap-2 mb-2">
              <i class="ti {{ $waktu ? 'ti-circle-check text-success' : 'ti-circle text-secondary' }} fs-5"></i>
              <div>{{ $label }}@if ($waktu)<div class="small text-secondary">{{ $waktu->format('d/m/Y H:i') }}</div>@endif</div>
            </li>
          @endforeach
        </ul>
        @if ($order->status === 'diterima')
          <hr>
          <div class="small">Penerima: {{ $order->penerima ?? '-' }}<br>Dikonfirmasi oleh {{ $order->dikonfirmasi_oleh_pelanggan ? 'pelanggan' : 'sopir' }}</div>
          @if ($order->bukti_terima)<a href="{{ asset('storage/'.$order->bukti_terima) }}" target="_blank" class="small">Lihat foto bukti terima</a>@endif
        @endif
        @if ($order->sopir && $staf)<div class="small text-secondary mt-2">Sopir: {{ $order->sopir->name }}</div>@endif
      </div></div>
      @endif
    </div>
  </div>
@endsection
