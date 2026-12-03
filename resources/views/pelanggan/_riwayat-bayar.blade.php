<div class="table-responsive">
  <table class="table table-sm mb-0">
    <thead><tr><th>Tanggal</th><th>Nota</th><th>Metode</th><th class="text-end">Jumlah</th></tr></thead>
    <tbody>
      @forelse ($riwayat as $p)
        <tr><td>{{ $p->tanggal->format('d/m/Y') }}</td><td>{{ $p->order->nomor_nota }}</td><td>{{ $p->metodeLabel() }}</td><td class="text-end">@rupiah($p->jumlah)</td></tr>
      @empty
        <tr><td colspan="4" class="text-secondary">Belum ada pembayaran.</td></tr>
      @endforelse
    </tbody>
  </table>
</div>
