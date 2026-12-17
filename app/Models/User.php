<?php

namespace App\Models;

// use Illuminate\Contracts\Auth\MustVerifyEmail;
use App\Services\MediaStorageService;
use Database\Factories\UserFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Hidden;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;

#[Fillable(['name', 'username', 'wilayah_id', 'role', 'is_active', 'dinonaktifkan_pada', 'email', 'no_hp', 'email_verified_at', 'no_hp_verified_at', 'password', 'foto_profil', 'bio'])]
#[Hidden(['password', 'remember_token'])]
class User extends Authenticatable
{
    /** @use HasFactory<UserFactory> */
    use HasFactory, Notifiable;

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'no_hp_verified_at' => 'datetime',
            'dinonaktifkan_pada' => 'datetime',
            'is_active' => 'boolean',
            'password' => 'hashed',
        ];
    }

    public function isAdmin(): bool
    {
        return $this->role === 'admin';
    }

    public function isActive(): bool
    {
        return $this->is_active ?? true;
    }

    public function wilayah(): BelongsTo
    {
        return $this->belongsTo(Wilayah::class, 'wilayah_id');
    }

    public function barang(): HasMany
    {
        return $this->hasMany(Barang::class, 'user_id');
    }

    public function wishlist(): HasMany
    {
        return $this->hasMany(Wishlist::class, 'user_id');
    }

    public function roomChatSebagaiPembeli(): HasMany
    {
        return $this->hasMany(RoomChat::class, 'pembeli_id');
    }

    public function roomChatSebagaiPenjual(): HasMany
    {
        return $this->hasMany(RoomChat::class, 'penjual_id');
    }

    public function pushSubscriptions(): HasMany
    {
        return $this->hasMany(PushSubscription::class, 'user_id');
    }

    public function urlFotoProfil(): ?string
    {
        return MediaStorageService::resolveUrl($this->foto_profil);
    }

    public function inisial(): string
    {
        $parts = preg_split('/\s+/', trim((string) $this->name)) ?: [];
        $initials = '';
        foreach (array_slice($parts, 0, 2) as $part) {
            $initials .= mb_strtoupper(mb_substr($part, 0, 1));
        }

        return $initials !== '' ? $initials : 'U';
    }

    public function hasVerifiedEmail(): bool
    {
        return ! empty($this->email) && $this->email_verified_at !== null;
    }

    public function hasVerifiedPhone(): bool
    {
        return ! empty($this->no_hp) && $this->no_hp_verified_at !== null;
    }
}
