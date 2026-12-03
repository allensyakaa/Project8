@php
  $role = auth()->user()->role;
  $jumlahKeranjang = $role === 'pelanggan' ? (auth()->user()->customer?->cartItems()->count() ?? 0) : 0;

  // [label, ikon, nama route, pola route yang menandai menu aktif]
  $menus = [
    'pelanggan' => [
      ['Dashboard', 'ti-layout-dashboard', 'pelanggan.dashboard', ['pelanggan.dashboard']],
      ['Katalog Barang', 'ti-shopping-bag', 'pelanggan.katalog', ['pelanggan.katalog']],
      ['Buat Pesanan', 'ti-receipt', 'pelanggan.pesanan.create', ['pelanggan.pesanan.create']],
      ['Pesanan Saya', 'ti-list-details', 'pelanggan.pesanan.index', ['pelanggan.pesanan.index', 'pelanggan.pesanan.show']],
      ['Bon Saya', 'ti-notebook', 'pelanggan.bon', ['pelanggan.bon']],
      ['Keranjang', 'ti-shopping-cart', 'pelanggan.keranjang', ['pelanggan.keranjang*']],
    ],
    'kasir' => [
      ['Dashboard', 'ti-layout-dashboard', 'kasir.dashboard', ['kasir.dashboard']],
      ['Catat Pesanan', 'ti-cash-register', 'staf.pesanan.create', ['staf.pesanan.create']],
      ['Daftar Pesanan', 'ti-list-details', 'staf.pesanan.index', ['staf.pesanan.index', 'staf.pesanan.show']],
      ['Harga & Ketersediaan', 'ti-tags', 'staf.harga', ['staf.harga']],
      ['Bon Pelanggan', 'ti-notebook', 'staf.bon.index', ['staf.bon.*']],
      ['Data Pelanggan', 'ti-users', 'staf.pelanggan.index', ['staf.pelanggan.*']],
    ],
    'owner' => [
      ['Dashboard', 'ti-layout-dashboard', 'owner.dashboard', ['owner.dashboard']],
      ['Catat Pesanan', 'ti-cash-register', 'staf.pesanan.create', ['staf.pesanan.create']],
      ['Daftar Pesanan', 'ti-list-details', 'staf.pesanan.index', ['staf.pesanan.index', 'staf.pesanan.show']],
      ['Kelola Barang', 'ti-packages', 'owner.produk.index', ['owner.produk.*']],
      ['Stok', 'ti-box', 'owner.stok.index', ['owner.stok.*']],
      ['Pesan Ulang', 'ti-truck-delivery', 'owner.pesanulang.index', ['owner.pesanulang.*']],
      ['Bon Pelanggan', 'ti-notebook', 'staf.bon.index', ['staf.bon.*']],
      ['Data Pelanggan', 'ti-users', 'staf.pelanggan.index', ['staf.pelanggan.*']],
      ['Laporan', 'ti-chart-bar', 'owner.laporan', ['owner.laporan']],
      ['Kelola Staf', 'ti-users-group', 'owner.staf.index', ['owner.staf.*']],
    ],
    'gudang' => [
      ['Pesanan Disiapkan', 'ti-clipboard-check', 'gudang.dashboard', ['gudang.dashboard', 'gudang.pesanan.*']],
      ['Hitung Stok', 'ti-box', 'gudang.stok', ['gudang.stok']],
    ],
    'sopir' => [
      ['Daftar Antaran', 'ti-truck', 'sopir.dashboard', ['sopir.*']],
    ],
  ][$role];
@endphp
<ul class="navbar-nav flex-column">
  <li class="nav-item">
    <div class="nav-heading">Menu {{ auth()->user()->roleLabel() }}</div>
    <hr class="mx-5 nav-line mb-1" />
  </li>
  @foreach ($menus as [$label, $icon, $nama, $pola])
    <li class="nav-item">
      <a class="nav-link {{ request()->routeIs(...$pola) ? 'active' : '' }}" href="{{ route($nama) }}">
        <span class="nav-icon"><i class="ti {{ $icon }} fs-5"></i></span>
        <span class="text">{{ $label }}</span>
        @if ($nama === 'pelanggan.keranjang' && $jumlahKeranjang)
        <span class="badge bg-danger ms-auto">{{ $jumlahKeranjang }}</span>
        @endif
      </a>
    </li>
  @endforeach
</ul>
