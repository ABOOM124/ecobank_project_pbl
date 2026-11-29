<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * Model Eloquent untuk header transaksi setoran sampah (`transaksi`).
 * Menyimpan kode transaksi, status, tahap proses, metode pengiriman, serta relasi pengguna & rincian item.
 */
class Transaction extends Model
{
    protected $table = 'transaksi';

    protected $primaryKey = 'id_transaksi';

    public const CREATED_AT = 'dibuat_pada';

    public const UPDATED_AT = 'diperbarui_pada';

    protected $fillable = [
        'kode_transaksi',
        'id_pengguna',
        'id_pengurus',
        'nama_pelanggan',
        'tanggal',
        'status',
        'tahap_proses',
        'metode_pengiriman',
        'alamat_jemput',
    ];

    protected function casts(): array
    {
        return [
            'tanggal' => 'datetime',
        ];
    }

    /**
     * Satu transaksi setoran bisa berisi satu atau lebih rincian jenis sampah.
     */
    public function details(): HasMany
    {
        return $this->hasMany(TransactionDetail::class, 'id_transaksi', 'id_transaksi');
    }

    /**
     * Anggota pemilik transaksi setoran ini.
     */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class, 'id_pengguna', 'id_pengguna');
    }

    /**
     * Pengurus/admin yang memproses atau menyetujui transaksi ini.
     */
    public function pengurus(): BelongsTo
    {
        return $this->belongsTo(Pengurus::class, 'id_pengurus', 'id_pengurus');
    }
}
