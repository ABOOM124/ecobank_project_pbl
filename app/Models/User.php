<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Foundation\Auth\User as Authenticatable;

class User extends Authenticatable
{
    protected $table = 'pengguna';

    protected $primaryKey = 'id_pengguna';

    public const CREATED_AT = 'dibuat_pada';

    public const UPDATED_AT = 'diperbarui_pada';

    protected $fillable = [
        'nama',
        'alamat',
        'email',
        'password',
        'telepon',
        'kecamatan',
        'peran',
        'saldo',
        'bank_tujuan',
        'nomor_rekening',
        'nama_rekening',
    ];

    protected $hidden = [
        'password',
        'remember_token',
        'bank_tujuan',
        'nomor_rekening',
        'nama_rekening',
    ];

    protected function casts(): array
    {
        return [
            // Hash otomatis saat mengisi password dan enkripsi untuk data rekening.
            'password' => 'hashed',
            'saldo' => 'decimal:2',
            'nomor_rekening' => 'encrypted',
            'nama_rekening' => 'encrypted',
        ];
    }

    public function isAdmin(): bool
    {
        return $this->peran === 'admin';
    }

    /**
     * Ambil maksimal 2 huruf inisial nama untuk avatar di header.
     */
    public function inisial(): string
    {
        $bagian = preg_split('/\s+/', trim((string) $this->nama)) ?: [];
        $inisial = '';

        foreach (array_slice($bagian, 0, 2) as $kata) {
            if ($kata !== '') {
                $inisial .= mb_strtoupper(mb_substr($kata, 0, 1));
            }
        }

        return $inisial !== '' ? $inisial : 'U';
    }

    public function pengurus(): HasOne
    {
        return $this->hasOne(Pengurus::class, 'id_pengguna', 'id_pengguna');
    }

    /**
     * Ambil ID pengurus milik akun admin (otomatis dibuat jika admin dipromosikan langsung dari database).
     */
    public function ensurePengurusId(): int
    {
        $idPengurus = $this->pengurus()->value('id_pengurus');
        if ($idPengurus !== null) {
            return (int) $idPengurus;
        }

        return (int) Pengurus::firstOrCreate(
            ['id_pengguna' => $this->id_pengguna],
            ['jabatan' => 'Admin Bank Sampah', 'aktif' => true],
        )->id_pengurus;
    }

    public function transactions(): HasMany
    {
        return $this->hasMany(Transaction::class, 'id_pengguna', 'id_pengguna');
    }

    public function withdrawals(): HasMany
    {
        return $this->hasMany(Withdrawal::class, 'id_pengguna', 'id_pengguna');
    }

    protected static function booted(): void
    {
        static::saved(function (User $user): void {
            if ($user->peran === 'admin') {
                Pengurus::firstOrCreate(
                    ['id_pengguna' => $user->id_pengguna],
                    ['jabatan' => 'Admin Bank Sampah', 'aktif' => true],
                );
            } else {
                Pengurus::where('id_pengguna', $user->id_pengguna)->delete();
            }
        });
    }
}
