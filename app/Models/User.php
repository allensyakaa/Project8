<?php

namespace App\Models;

use Database\Factories\UserFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Hidden;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;

#[Fillable(['name', 'email', 'password'])]
#[Hidden(['password', 'remember_token'])]
class User extends Authenticatable
{
    /** @use HasFactory<UserFactory> */
    use HasFactory, Notifiable;

    public const ROLE_PELANGGAN = 'pelanggan';
    public const ROLE_KASIR = 'kasir';
    public const ROLE_OWNER = 'owner';
    public const ROLE_GUDANG = 'gudang';
    public const ROLE_SOPIR = 'sopir';

    public const ROLES = [
        self::ROLE_PELANGGAN,
        self::ROLE_KASIR,
        self::ROLE_OWNER,
        self::ROLE_GUDANG,
        self::ROLE_SOPIR,
    ];

    public const ROLE_LABELS = [
        self::ROLE_PELANGGAN => 'Pelanggan',
        self::ROLE_KASIR => 'Kasir',
        self::ROLE_OWNER => 'Pemilik Toko',
        self::ROLE_GUDANG => 'Petugas Gudang',
        self::ROLE_SOPIR => 'Sopir',
    ];

    // Akun yang dibuat oleh pemilik toko (pelanggan mendaftar sendiri)
    public const ROLE_STAF = [self::ROLE_KASIR, self::ROLE_GUDANG, self::ROLE_SOPIR];

    /**
     * Nama route dashboard sesuai role user.
     */
    public function dashboardRoute(): string
    {
        return $this->role.'.dashboard';
    }

    public function roleLabel(): string
    {
        return self::ROLE_LABELS[$this->role] ?? ucfirst((string) $this->role);
    }

    // Kasir dan pemilik memakai tampilan web yang sama untuk mengelola pesanan
    public function isStaf(): bool
    {
        return in_array($this->role, [self::ROLE_KASIR, self::ROLE_OWNER], true);
    }

    public function isOwner(): bool
    {
        return $this->role === self::ROLE_OWNER;
    }

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'password' => 'hashed',
        ];
    }

    public function customer(): HasOne
    {
        return $this->hasOne(Customer::class);
    }

    // Profil pelanggan milik akun ini (dibuat otomatis kalau belum ada)
    public function profilPelanggan(): Customer
    {
        return $this->customer ?: $this->customer()->create(['nama' => $this->name]);
    }
}
