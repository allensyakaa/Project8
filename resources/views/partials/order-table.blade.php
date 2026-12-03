{{-- Tabel ringkas pesanan. Variabel: $orders, $rp, opsional $tanpaBayar dan $tanpaStatus --}}
<div class="table-responsive">
  <table class="table table-hover align-middle mb-0">
    <thead>
      <tr><th>Nota</th><th>Tanggal</th><th>Pelanggan</th><th class="text-end">Total</th>@if (empty($tanpaStatus))<th>Status</th>@endif @if (empty($tanpaBayar))<th>Bayar</th>@endif<th></th></tr>
    </thead>
    <tbody>
      @forelse ($orders as $o)
        <tr>
          <td class="fw-semibold">{{ $o->nomor_nota }}</td>
          <td>{{ $o->created_at->format('d/m/Y H:i') }}</td>
          <td>{{ $o->customer->nama ?? '-' }}</td>
          <td class="text-end">@rupiah($o->total_harga)</td>
          @if (empty($tanpaStatus))
            <td><span class="badge {{ $o->statusBadge() }}">{{ $o->statusLabel() }}</span></td>
          @endif
          @if (empty($tanpaBayar))
            <td>
              @if (in_array($o->status, \App\Models\Order::STATUS_BERLAKU, true))
                <span class="badge {{ $o->bayarBadge() }}">{{ $o->bayarLabel() }}</span>
              @else
                -
              @endif
            </td>
          @endif
          <td class="text-end"><a href="{{ route($rp.'.show', $o) }}" class="btn btn-sm btn-outline-primary">Detail</a></td>
        </tr>
      @empty
        <tr><td colspan="7" class="text-center text-secondary py-5">Belum ada pesanan.</td></tr>
      @endforelse
    </tbody>
  </table>
</div>
