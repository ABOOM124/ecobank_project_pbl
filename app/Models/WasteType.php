<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * Model Eloquent untuk master daftar jenis sampah dan harga per kilogram (`jenis_sampah`).
 */
class WasteType extends Model
{
    protected $table = 'jenis_sampah';

    protected $primaryKey = 'id_sampah';

    public const CREATED_AT = 'dibuat_pada';

    public const UPDATED_AT = 'diperbarui_pada';

    protected $fillable = [
        'nama_sampah',
        'kategori',
        'harga_per_kg',
        'aktif',
    ];

    protected function casts(): array
    {
        return [
            'harga_per_kg' => 'float',
            'aktif' => 'boolean',
        ];
    }

    /**
     * Seluruh baris rincian transaksi yang menggunakan jenis sampah ini.
     */
    public function detailTransaksi(): HasMany
    {
        return $this->hasMany(TransactionDetail::class, 'id_sampah', 'id_sampah');
    }
}
