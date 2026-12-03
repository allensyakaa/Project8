<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Product extends Model
{
    // Status ketersediaan untuk kasir: [label, kelas badge]. Jumlah stok tidak ditampilkan ke kasir/pelanggan.
    public const KETERSEDIAAN = [
        'tersedia' => ['Tersedia', 'bg-success'],
        'terbatas' => ['Terbatas', 'bg-warning text-dark'],
        'kosong' => ['Kosong', 'bg-danger'],
    ];

    public const SATUAN = ['batang', 'meter', 'potongan'];

    protected $guarded = [];

    protected function casts(): array
    {
        return [
            'price' => 'integer',
            'price_langganan' => 'integer',
            'harga_modal' => 'integer',
            'stok' => 'float',
            'stok_minimum' => 'float',
            'harga_updated_at' => 'datetime',
            'aktif' => 'boolean',
        ];
    }

    public function items(): HasMany
    {
        return $this->hasMany(OrderItem::class);
    }

    public function movements(): HasMany
    {
        return $this->hasMany(StockMovement::class);
    }

    public function scopeAktif(Builder $query): Builder
    {
        return $query->where('aktif', true);
    }

    // Pencarian per kata: cocok ke nama, jenis, varian, atau kegunaan ("jendela geser")
    public function scopeCari(Builder $query, ?string $kata): Builder
    {
        foreach (preg_split('/\s+/', trim((string) $kata), -1, PREG_SPLIT_NO_EMPTY) as $k) {
            $like = '%'.$k.'%';
            $query->where(function ($q) use ($like) {
                $q->where('name', 'like', $like)
                    ->orWhere('jenis', 'like', $like)
                    ->orWhere('kegunaan', 'like', $like)
                    ->orWhere('tebal', 'like', $like)
                    ->orWhere('panjang', 'like', $like)
                    ->orWhere('warna', 'like', $like);
            });
        }

        return $query;
    }

    public function varian(): string
    {
        return collect([$this->tebal, $this->panjang, $this->warna])->filter()->implode(' · ');
    }

    // Nama lengkap barang beserta varian, mis. "Hollow 4x4 (1,0 mm · 6 m · Silver)"
    public function label(): string
    {
        $varian = $this->varian();

        return $varian !== '' ? $this->name.' ('.$varian.')' : $this->name;
    }

    public function statusKetersediaan(): string
    {
        if ($this->stok <= 0) {
            return 'kosong';
        }

        return $this->stok <= $this->stok_minimum ? 'terbatas' : 'tersedia';
    }

    public function ketersediaanLabel(): string
    {
        return self::KETERSEDIAAN[$this->statusKetersediaan()][0];
    }

    public function ketersediaanBadge(): string
    {
        return self::KETERSEDIAAN[$this->statusKetersediaan()][1];
    }

    // Harga yang berlaku untuk pelanggan tertentu (langganan atau biasa)
    public function priceFor(?Customer $customer): int
    {
        if ($customer && $customer->is_langganan && $this->price_langganan > 0) {
            return $this->price_langganan;
        }

        return $this->price;
    }
}
