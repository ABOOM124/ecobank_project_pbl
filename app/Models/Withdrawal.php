<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Model Eloquent untuk permintaan penarikan saldo anggota (`penarikan_saldo`).
 * Data nomor dan nama rekening otomatis dienkripsi saat disimpan di database.
 */
class Withdrawal extends Model
{
    protected $table = 'penarikan_saldo';

    protected $primaryKey = 'id_penarikan';

    public const CREATED_AT = 'dibuat_pada';

    public const UPDATED_AT = 'diperbarui_pada';

    protected $fillable = [
        'kode_penarikan',
        'id_pengguna',
        'jumlah',
        'bank_tujuan',
        'nomor_rekening',
        'nama_rekening',
        'status',
        'alasan_penolakan',
        'referensi_transfer',
        'ditinjau_pada',
        'dibayar_pada',
    ];

    protected function casts(): array
    {
        return [
            'jumlah' => 'integer',
            'nomor_rekening' => 'encrypted',
            'nama_rekening' => 'encrypted',
            'ditinjau_pada' => 'datetime',
            'dibayar_pada' => 'datetime',
        ];
    }

    /**
     * Anggota yang mengajukan permintaan penarikan saldo ini.
     */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class, 'id_pengguna', 'id_pengguna');
    }
}
