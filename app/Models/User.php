<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Illuminate\Support\Facades\Storage;

class User extends Authenticatable
{
    use HasFactory, Notifiable;

    public const ROLE_ADMIN = 'admin';

    public const ROLE_USER = 'user';

    // role dan is_active sengaja tidak fillable agar tidak bisa diisi dari form.
    protected $fillable = ['name', 'email', 'phone', 'password'];

    protected $hidden = ['password', 'remember_token'];

    protected function casts(): array
    {
        return [
            'password' => 'hashed',
            'is_active' => 'boolean',
        ];
    }

    public function isAdmin(): bool
    {
        return $this->role === self::ROLE_ADMIN;
    }

    /** Foto profil disimpan di disk privat, satu berkas per akun, tanpa kolom database. */
    public function avatarPath(): string
    {
        return "profil/{$this->id}";
    }

    public function hasAvatar(): bool
    {
        return Storage::disk('local')->exists($this->avatarPath());
    }

    /** Alamat foto profil admin. Null berarti tampilkan huruf awal nama. */
    public function avatarUrl(): ?string
    {
        if (! $this->isAdmin()) {
            return null;
        }

        if ($this->hasAvatar()) {
            // Angka waktu di URL membuat browser memuat foto yang baru.
            return route('admin.profile.photo', ['v' => Storage::disk('local')->lastModified($this->avatarPath())]);
        }

        return file_exists(public_path('images/admin-avatar.png')) ? asset('images/admin-avatar.png') : null;
    }

    public function reports(): HasMany
    {
        return $this->hasMany(Report::class);
    }
}