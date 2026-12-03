<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Order extends Model
{
    // Alur status pesanan (ID-D4) ditambah "menunggu konfirmasi" untuk draf/pesanan dari aplikasi
    public const STATUS = [
        'menunggu_konfirmasi' => ['Menunggu Konfirmasi', 'bg-secondary'],
        'menunggu_disiapkan' => ['Menunggu Disiapkan', 'bg-warning text-dark'],
        'disiapkan' => ['Disiapkan', 'bg-info text-dark'],
        'dimuat' => ['Dimuat', 'bg-primary'],
        'diantar' => ['Diantar', 'bg-primary'],
        'diterima' => ['Diterima', 'bg-success'],
        'dibatalkan' => ['Dibatalkan', 'bg-danger'],
    ];

    // Status pesanan yang sudah resmi menjadi nota/penjualan
    public const STATUS_BERLAKU = ['menunggu_disiapkan', 'disiapkan', 'dimuat', 'diantar', 'diterima'];

    public const STATUS_BAYAR = [
        'belum_lunas' => ['Belum Lunas', 'bg-danger'],
        'dibayar_sebagian' => ['Dibayar Sebagian', 'bg-warning text-dark'],
        'lunas' => ['Lunas', 'bg-success'],
    ];

    public const SUMBER = [
        'toko' => 'Datang ke toko',
        'telepon_pemilik' => 'Telepon dari pemilik',
        'telepon_pelanggan' => 'Telepon dari pelanggan',
        'aplikasi' => 'Aplikasi pelanggan',
    ];

    public const METODE = [
        'tunai' => 'Tunai',
        'transfer_bank' => 'Transfer Bank',
        'e_wallet' => 'E-Wallet',
        'bon' => 'Bon (tempo)',
    ];

    // Cara pembayaran yang bisa dicatat saat uang diterima (bon adalah rencana bayar, bukan pembayaran)
    public const METODE_BAYAR = ['tunai', 'transfer_bank', 'e_wallet'];

    public const WILAYAH = ['dalam_kota' => 'Dalam kota', 'luar_kota' => 'Luar kota'];

    protected $guarded = [];

    protected function casts(): array
    {
        return [
            'total_harga' => 'integer',
            'total_dibayar' => 'integer',
            'jatuh_tempo' => 'date',
            'perkiraan_antar' => 'date',
            'dikonfirmasi_at' => 'datetime',
            'disiapkan_at' => 'datetime',
            'dimuat_at' => 'datetime',
            'diantar_at' => 'datetime',
            'diterima_at' => 'datetime',
            'dikonfirmasi_oleh_pelanggan' => 'boolean',
            'ada_selisih' => 'boolean',
        ];
    }

    public function customer(): BelongsTo
    {
        return $this->belongsTo(Customer::class);
    }

    public function pembuat(): BelongsTo
    {
        return $this->belongsTo(User::class, 'dibuat_oleh');
    }

    public function sopir(): BelongsTo
    {
        return $this->belongsTo(User::class, 'sopir_id');
    }

    public function items(): HasMany
    {
        return $this->hasMany(OrderItem::class);
    }

    public function payments(): HasMany
    {
        return $this->hasMany(Payment::class);
    }

    public function scopeBerlaku(Builder $query): Builder
    {
        return $query->whereIn('status', self::STATUS_BERLAKU);
    }

    public function scopeBelumLunas(Builder $query): Builder
    {
        return $query->where('status_bayar', '!=', 'lunas');
    }

    public function sisa(): int
    {
        return max(0, $this->total_harga - $this->total_dibayar);
    }

    public function terlambat(): bool
    {
        return $this->sisa() > 0
            && in_array($this->status, self::STATUS_BERLAKU, true)
            && $this->jatuh_tempo !== null
            && $this->jatuh_tempo->isPast()
            && ! $this->jatuh_tempo->isToday();
    }

    public function statusLabel(): string
    {
        return self::STATUS[$this->status][0] ?? $this->status;
    }

    public function statusBadge(): string
    {
        return self::STATUS[$this->status][1] ?? 'bg-secondary';
    }

    public function bayarLabel(): string
    {
        return self::STATUS_BAYAR[$this->status_bayar][0] ?? $this->status_bayar;
    }

    public function bayarBadge(): string
    {
        return self::STATUS_BAYAR[$this->status_bayar][1] ?? 'bg-secondary';
    }

    public function sumberLabel(): string
    {
        return self::SUMBER[$this->sumber] ?? $this->sumber;
    }

    public function metodeLabel(): string
    {
        return self::METODE[$this->metode_pembayaran] ?? $this->metode_pembayaran;
    }
}
