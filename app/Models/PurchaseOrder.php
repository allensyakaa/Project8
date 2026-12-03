<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class PurchaseOrder extends Model
{
    public const STATUS = [
        'dipesan' => ['Dipesan', 'bg-warning text-dark'],
        'diterima' => ['Diterima', 'bg-success'],
    ];

    protected $guarded = [];

    protected function casts(): array
    {
        return ['tanggal_pesan' => 'date', 'tanggal_terima' => 'date'];
    }

    public function supplier(): BelongsTo
    {
        return $this->belongsTo(Supplier::class);
    }

    public function items(): HasMany
    {
        return $this->hasMany(PurchaseOrderItem::class);
    }

    public function statusLabel(): string
    {
        return self::STATUS[$this->status][0] ?? $this->status;
    }

    public function statusBadge(): string
    {
        return self::STATUS[$this->status][1] ?? 'bg-secondary';
    }
}
