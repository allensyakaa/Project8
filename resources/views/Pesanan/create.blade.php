@extends('layouts.app')
@section('title', $staf ? 'Catat Pesanan' : 'Buat Pesanan')
@section('content')
  <h1 class="h2 mb-1">{{ $staf ? 'Catat Pesanan' : 'Form Pemesanan' }}</h1>
  <p class="text-secondary mb-6">
    {{ $staf ? 'Pesanan dari toko maupun telepon dicatat dengan format yang sama.' : 'Pilih barang langkah demi langkah, tambahkan ke pesanan, lalu kirim.' }}
  </p>

  <form method="POST" action="{{ route($rp.'.store') }}" enctype="multipart/form-data" id="formPesanan">
    @csrf
    <div class="row g-6">
      <div class="col-lg-7">
        {{-- 1. Pilih barang bertahap --}}
        <div class="card card-lg mb-6"><div class="card-body">
          <h5 class="mb-3">1. Pilih Barang</h5>
          <input type="search" id="cari" class="form-control mb-3" placeholder="Cari lewat nama, ciri, atau kegunaan (mis. jendela geser)">
          <div class="row g-2" id="langkah">
            @foreach (['jenis' => 'Jenis', 'name' => 'Barang', 'tebal' => 'Tebal', 'panjang' => 'Panjang / ukuran', 'warna' => 'Warna', 'satuan' => 'Satuan'] as $k => $label)
              <div class="col-md-4 col-6">
                <label class="form-label small mb-1">{{ $label }}</label>
                <select class="form-select" id="step-{{ $k }}"></select>
              </div>
            @endforeach
          </div>
          <div id="infoBarang" class="alert alert-light border mt-3 mb-3" style="display:none"></div>
          <div class="row g-2 align-items-end">
            <div class="col-md-3 col-6">
              <label class="form-label small mb-1">Jumlah</label>
              <input type="number" id="jumlahBaru" class="form-control" min="0.01" step="0.01" value="1">
            </div>
            <div class="col-md-5 col-6">
              <label class="form-label small mb-1">Ukuran potong (opsional)</label>
              <input type="text" id="potongBaru" class="form-control" maxlength="150" placeholder="mis. 3 potong @ 2 m">
            </div>
            <div class="col-md-4">
              <button type="button" id="tambah" class="btn btn-primary w-100" disabled>+ Tambah ke pesanan</button>
            </div>
          </div>
        </div></div>

        {{-- 2. Keranjang --}}
        <div class="card card-lg"><div class="card-body">
          <h5 class="mb-3">2. Barang dalam Pesanan</h5>
          <div class="table-responsive">
            <table class="table align-middle mb-0">
              <thead><tr><th>Barang</th><th style="width:110px">Jumlah</th><th style="width:150px">Harga satuan</th><th class="text-end">Subtotal</th><th></th></tr></thead>
              <tbody id="keranjang"></tbody>
              <tfoot><tr><th colspan="3" class="text-end">Total</th><th class="text-end" id="total">Rp 0</th><th></th></tr></tfoot>
            </table>
          </div>
        </div></div>
      </div>

      <div class="col-lg-5">
        <div class="card card-lg mb-6"><div class="card-body">
          <h5 class="mb-3">3. Pemesan dan Pengiriman</h5>

          @if ($staf)
            <div class="mb-3">
              <label class="form-label">Sumber pesanan</label>
              <select name="sumber" class="form-select" required>
                @foreach (['toko', 'telepon_pemilik', 'telepon_pelanggan'] as $k)
                  <option value="{{ $k }}" @selected(old('sumber', 'toko') === $k)>{{ \App\Models\Order::SUMBER[$k] }}</option>
                @endforeach
              </select>
            </div>
            <div class="mb-3">
              <label class="form-label">Pelanggan</label>
              <select name="customer_id" id="pelanggan" class="form-select">
                <option value="">+ Pelanggan baru</option>
                @foreach ($daftarPelanggan as $c)
                  <option value="{{ $c['id'] }}" @selected((string) $pelangganDipilih === (string) $c['id'])>{{ $c['nama'] }}{{ $c['langganan'] ? ' ⭐' : '' }}</option>
                @endforeach
              </select>
            </div>
            <div id="pelangganBaru" class="row g-2 mb-3">
              <div class="col-12"><input type="text" name="nama_baru" value="{{ old('nama_baru') }}" class="form-control" placeholder="Nama pelanggan baru"></div>
              <div class="col-12"><input type="text" name="telepon_baru" value="{{ old('telepon_baru') }}" class="form-control" placeholder="No. telepon"></div>
            </div>
          @endif

          <div class="mb-3">
            <label class="form-label">Tujuan pengiriman</label>
            <select name="wilayah" class="form-select" required>
              @foreach (\App\Models\Order::WILAYAH as $k => $v)
                <option value="{{ $k }}" @selected(old('wilayah', $pelanggan?->wilayah ?? 'dalam_kota') === $k)>{{ $v }}</option>
              @endforeach
            </select>
          </div>
          <div class="mb-3">
            <label class="form-label">Alamat pengantaran</label>
            <textarea name="alamat" id="alamat" rows="3" class="form-control" required>{{ old('alamat', $pelanggan?->alamat) }}</textarea>
          </div>
          @if ($staf)
            <div class="mb-3">
              <label class="form-label">Perkiraan antar (opsional)</label>
              <input type="date" name="perkiraan_antar" value="{{ old('perkiraan_antar') }}" class="form-control">
            </div>
          @endif
        </div></div>

        <div class="card card-lg mb-6"><div class="card-body">
          <h5 class="mb-3">4. Catatan dan Pembayaran</h5>
          <div class="mb-3">
            <label class="form-label">Catatan / ciri barang (opsional)</label>
            <textarea name="catatan" rows="2" class="form-control" placeholder="mis. yang untuk jendela geser, panjang sekitar 2 m">{{ old('catatan') }}</textarea>
          </div>
          <div class="mb-3">
            <label class="form-label">Foto barang yang dimaksud (opsional)</label>
            <input type="file" name="foto_ciri" accept="image/*" class="form-control">
          </div>
          <div class="mb-3">
            <label class="form-label">Rencana pembayaran</label>
            <select name="metode_pembayaran" class="form-select" required>
              @foreach (\App\Models\Order::METODE as $k => $v)
                <option value="{{ $k }}" @selected(old('metode_pembayaran', 'tunai') === $k)>{{ $v }}</option>
              @endforeach
            </select>
            <div class="form-text">Bon (tempo): bayar belakangan, jatuh tempo 30 hari.</div>
          </div>
          <div class="mb-0">
            <label class="form-label">Bukti transfer (jika sudah bayar)</label>
            <input type="file" name="bukti_pembayaran" accept="image/*" class="form-control">
          </div>
        </div></div>

        <button type="submit" class="btn btn-primary btn-lg w-100 mb-2">{{ $staf ? 'Simpan Pesanan' : 'Kirim Pesanan' }}</button>
        <a href="{{ route($staf ? 'staf.pesanan.index' : 'pelanggan.dashboard') }}" class="btn btn-light w-100">Batal</a>
      </div>
    </div>
  </form>
@endsection

@push('scripts')
<script>
  const katalog = @json($katalog);
  const daftarPelanggan = @json($daftarPelanggan);
  const STAF = @json($staf);
  const LANGGANAN_SAYA = @json((bool) ($pelanggan?->is_langganan));
  const awal = @json($prefill);

  const KUNCI = ['jenis', 'name', 'tebal', 'panjang', 'warna', 'satuan'];
  const pilih = {};
  let keranjang = [];

  const $ = (id) => document.getElementById(id);
  const esc = (t) => String(t ?? '').replace(/[&<>"']/g, (c) => ({ '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' }[c]));
  const rp = (n) => 'Rp ' + Math.round(n).toLocaleString('id-ID');
  const nilai = (p, k) => p[k] || '-';
    const thumb = (p, ukuran) => p.foto
    ? '<img src="' + esc(p.foto) + '" alt="" class="rounded flex-shrink-0" style="width:' + ukuran + 'px;height:' + ukuran + 'px;object-fit:cover">'
    : '<div class="rounded bg-light text-secondary d-flex align-items-center justify-content-center flex-shrink-0" style="width:' + ukuran + 'px;height:' + ukuran + 'px"><i class="ti ti-photo fs-4"></i></div>';


  function langganan() {
    if (!STAF) return LANGGANAN_SAYA;
    const el = $('pelanggan');
    const c = daftarPelanggan.find((x) => String(x.id) === (el ? el.value : ''));
    return c ? c.langganan : false;
  }
  function harga(p) {
    return langganan() && p.harga_langganan > 0 ? p.harga_langganan : p.harga_biasa;
  }
  function lolosCari(p) {
    const kata = $('cari').value.toLowerCase().split(/\s+/).filter(Boolean);
    const teks = [p.name, p.jenis, p.kegunaan, p.tebal, p.panjang, p.warna].join(' ').toLowerCase();
    return kata.every((k) => teks.includes(k));
  }
  function kandidat(sampai) {
    return katalog.filter((p) => lolosCari(p) && KUNCI.slice(0, sampai).every((k) => !pilih[k] || nilai(p, k) === pilih[k]));
  }

  // Pilihan tiap langkah hanya menampilkan nilai yang masih cocok dengan pilihan sebelumnya
  function gambarLangkah() {
    KUNCI.forEach((k, i) => {
      const el = $('step-' + k);
      const nilaiAda = [...new Set(kandidat(i).map((p) => nilai(p, k)))].sort();
      if (pilih[k] && !nilaiAda.includes(pilih[k])) pilih[k] = '';
      if (!pilih[k] && nilaiAda.length === 1) pilih[k] = nilaiAda[0];
      el.innerHTML = '<option value="">— pilih —</option>' +
        nilaiAda.map((v) => '<option value="' + esc(v) + '"' + (pilih[k] === v ? ' selected' : '') + '>' + esc(v) + '</option>').join('');
    });
    const info = $('infoBarang');
    const p = terpilih();
    $('tambah').disabled = !p;
    if (p) {
        info.style.display = '';
        info.innerHTML = '<div class="d-flex gap-3 align-items-center">' + thumb(p, 72) + '<div><strong>' + esc(p.label) + '</strong> / ' + esc(p.satuan) + ' — ' + rp(harga(p)) +
            (p.kegunaan ? '<br><span class="small text-secondary">Untuk: ' + esc(p.kegunaan) + '</span>' : '') + '</div></div>';
    } else {
      info.style.display = 'none';
    }
  }
  function terpilih() {
    if (!KUNCI.every((k) => pilih[k])) return null;
    const cocok = kandidat(KUNCI.length);
    return cocok.length ? cocok[0] : null;
  }

  function gambarKeranjang() {
    const tbody = $('keranjang');
    if (!keranjang.length) {
      tbody.innerHTML = '<tr><td colspan="5" class="text-center text-secondary py-4">Belum ada barang. Pilih barang di atas lalu tekan "Tambah".</td></tr>';
      $('total').textContent = rp(0);
      return;
    }
    let total = 0;
    tbody.innerHTML = keranjang.map((it, i) => {
      const p = katalog.find((x) => x.id === it.product_id);
      if (!p) return '';
      const h = it.manual ? Number(it.harga_satuan || 0) : harga(p);
      const sub = Math.round(h * Number(it.jumlah || 0));
      total += sub;
      return '<tr>' +
        '<td><div class="d-flex gap-2 align-items-center">' + thumb(p, 56) + '<div><div class="fw-semibold">' + esc(p.label) + '</div>' +
        '<div class="small text-secondary">per ' + esc(p.satuan) + (it.ukuran_potong ? ' · potong: ' + esc(it.ukuran_potong) : '') + '</div></div></div>' +
        '<input type="hidden" name="items[' + i + '][product_id]" value="' + p.id + '">' +
        '<input type="hidden" name="items[' + i + '][ukuran_potong]" value="' + esc(it.ukuran_potong || '') + '"></td>' +
        '<td><input type="number" class="form-control form-control-sm" name="items[' + i + '][jumlah]" min="0.01" step="0.01" value="' + esc(it.jumlah) + '" data-i="' + i + '" data-f="jumlah"></td>' +
        '<td>' + (STAF
          ? '<input type="number" class="form-control form-control-sm" name="items[' + i + '][harga_satuan]" min="0" value="' + esc(h) + '" data-i="' + i + '" data-f="harga">'
          : rp(h)) + '</td>' +
        '<td class="text-end">' + rp(sub) + '</td>' +
        '<td class="text-end"><button type="button" class="btn btn-sm btn-outline-danger" data-hapus="' + i + '">&times;</button></td>' +
        '</tr>';
    }).join('');
    $('total').textContent = rp(total);
  }

  // Perubahan angka tidak menggambar ulang tabel agar kursor tidak hilang
  $('keranjang').addEventListener('input', (e) => {
    const i = e.target.dataset.i;
    if (i === undefined) return;
    if (e.target.dataset.f === 'jumlah') keranjang[i].jumlah = e.target.value;
    if (e.target.dataset.f === 'harga') { keranjang[i].harga_satuan = e.target.value; keranjang[i].manual = true; }
    hitungTotal();
  });
  function hitungTotal() {
    let total = 0;
    document.querySelectorAll('#keranjang tr').forEach((tr, i) => {
      const it = keranjang[i];
      const p = it && katalog.find((x) => x.id === it.product_id);
      if (!p) return;
      const h = it.manual ? Number(it.harga_satuan || 0) : harga(p);
      const sub = Math.round(h * Number(it.jumlah || 0));
      total += sub;
      tr.children[3].textContent = rp(sub);
    });
    $('total').textContent = rp(total);
  }
  $('keranjang').addEventListener('click', (e) => {
    const i = e.target.dataset.hapus;
    if (i === undefined) return;
    keranjang.splice(Number(i), 1);
    gambarKeranjang();
  });

  $('tambah').addEventListener('click', () => {
    const p = terpilih();
    const jumlah = parseFloat($('jumlahBaru').value);
    if (!p || !(jumlah > 0)) return;
    keranjang.push({ product_id: p.id, jumlah: jumlah, harga_satuan: null, manual: false, ukuran_potong: $('potongBaru').value.trim() });
    $('jumlahBaru').value = 1;
    $('potongBaru').value = '';
    gambarKeranjang();
  });

  KUNCI.forEach((k) => $('step-' + k).addEventListener('change', (e) => {
    pilih[k] = e.target.value;
    // Pilihan setelahnya diulang karena daftar opsinya berubah
    KUNCI.slice(KUNCI.indexOf(k) + 1).forEach((n) => { pilih[n] = ''; });
    gambarLangkah();
  }));
  $('cari').addEventListener('input', gambarLangkah);

  if (STAF) {
    const el = $('pelanggan');
    const atur = () => {
      $('pelangganBaru').style.display = el.value ? 'none' : '';
      const c = daftarPelanggan.find((x) => String(x.id) === el.value);
      if (c) {
        if (c.alamat && !$('alamat').value) $('alamat').value = c.alamat;
        const w = document.querySelector('select[name=wilayah]');
        if (w && c.wilayah) w.value = c.wilayah;
      }
      gambarKeranjang();
      gambarLangkah();
    };
    el.addEventListener('change', atur);
    $('pelangganBaru').style.display = el.value ? 'none' : '';
  }

  keranjang = awal
    .filter((a) => katalog.some((p) => p.id === Number(a.product_id)))
    .map((a) => ({
      product_id: Number(a.product_id),
      jumlah: a.jumlah,
      harga_satuan: a.harga_satuan,
      manual: STAF && a.harga_satuan !== null && a.harga_satuan !== '',
      ukuran_potong: a.ukuran_potong || '',
    }));
  gambarLangkah();
  gambarKeranjang();
</script>
@endpush
