<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Customer extends Model
{
    protected $guarded = [];

    protected function casts(): array
    {
        return ['is_langganan' => 'boolean'];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function orders(): HasMany
    {
        return $this->hasMany(Order::class);
    }

    // Nota yang sudah dikonfirmasi tetapi belum lunas (bon / piutang)
    public function notaBelumLunas()
    {
        return $this->orders()->berlaku()->belumLunas()->orderBy('created_at');
    }

    public function saldoBon(): int
    {
        return (int) $this->orders()->berlaku()->belumLunas()
            ->selectRaw('COALESCE(SUM(total_harga - total_dibayar), 0) as saldo')
            ->value('saldo');
    }

    // Nomor WhatsApp format internasional (08xx -> 628xx) untuk tautan kirim nota
    public function nomorWa(): ?string
    {
        $angka = preg_replace('/\D+/', '', (string) $this->telepon);
        if ($angka === '') {
            return null;
        }
        if (str_starts_with($angka, '0')) {
            return '62'.substr($angka, 1);
        }

        return $angka;
    }
        public function cartItems(): HasMany
    {
        return $this->hasMany(CartItem::class);
    }
}
