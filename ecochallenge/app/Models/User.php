<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;

class User extends Authenticatable
{
    use HasFactory, Notifiable;

    public const ROLE_MAHASISWA = 'mahasiswa';

    public const ROLE_ADMIN = 'admin';

    protected $fillable = [
        'name',
        'username',
        'email',
        'password',
        'role',
        'is_active',
        'total_points',
    ];

    protected $hidden = [
        'password',
        'remember_token',
    ];

    /** Streak harian mahasiswa (PBI-26). */
    public function streak(): HasOne
    {
        return $this->hasOne(Streak::class);
    }

    public function isAdmin(): bool
    {
        return $this->role === self::ROLE_ADMIN;
    }

    /**

     * Total estimasi CO2e (gram) yang dihindari: jumlah co2e_awarded_gram dari klaim DITERIMA.
     * Klaim menunggu, ditolak, atau dibatalkan tidak ikut dijumlahkan (PBI-29).
     */
    public function totalCo2eGram(): int
    {
        return (int) Claim::query()
            ->where('user_id', $this->getKey())
            ->where('status', Claim::STATUS_APPROVED)
            ->sum('co2e_awarded_gram');
    }

    /**
     * PBI-40: Menonaktifkan akun pengguna.
     */
    public function deactivate(): void
    {
        $this->is_active = false;
        $this->save();
    }

    /**
     * PBI-40: Mengaktifkan kembali akun pengguna.
     */
    public function activate(): void
    {
        $this->is_active = true;
        $this->save();

    }

    /** Halaman awal setelah masuk, sesuai peran. */
    public static function homeRouteFor(self $user): string
    {
        return route($user->isAdmin() ? 'admin.dashboard' : 'dashboard');
    }

    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'password' => 'hashed',
            'is_active' => 'boolean',
            'total_points' => 'integer',
        ];
    }
}
