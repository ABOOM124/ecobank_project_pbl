<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * Profil khusus untuk pengguna yang berperan sebagai admin/pengurus bank sampah.
 * Data akun utama (nama, email, password) tetap berada di tabel `pengguna` agar tidak duplikat.
 */
class Pengurus extends Model
{
    protected $table = 'pengurus';

    protected $primaryKey = 'id_pengurus';

    public const CREATED_AT = 'dibuat_pada';

    public const UPDATED_AT = 'diperbarui_pada';

    protected $fillable = [
        'id_pengguna',
        'jabatan',
        'aktif',
    ];

    protected function casts(): array
    {
        return [
            'aktif' => 'boolean',
        ];
    }

    /**
     * Relasi balik ke akun utama pada tabel `pengguna`.
     */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class, 'id_pengguna', 'id_pengguna');
    }

    /**
     * Daftar transaksi setoran yang pernah diproses/disetujui oleh pengurus ini.
     */
    public function transactions(): HasMany
    {
        return $this->hasMany(Transaction::class, 'id_pengurus', 'id_pengurus');
    }
}
