<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class StockMovement extends Model
{
    public const TIPE = [
        'penjualan' => 'Penjualan',
        'pembatalan' => 'Pembatalan nota',
        'pembelian' => 'Barang dari pemasok',
        'penyesuaian' => 'Penyesuaian',
    ];

    protected $guarded = [];

    protected function casts(): array
    {
        return ['jumlah' => 'float', 'stok_setelah' => 'float'];
    }

    public function product(): BelongsTo
    {
        return $this->belongsTo(Product::class);
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function order(): BelongsTo
    {
        return $this->belongsTo(Order::class);
    }
}
