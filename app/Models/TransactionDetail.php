<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class TransactionDetail extends Model
{
    protected $table = 'detail_transaksi';

    protected $primaryKey = 'id_detail';

    public $timestamps = false;

    protected $fillable = [
        'id_transaksi',
        'id_sampah',
        'berat_kg',
        'harga_saat_transaksi',
        'subtotal',
    ];

    protected function casts(): array
    {
        return [
            'berat_kg' => 'float',
            'harga_saat_transaksi' => 'float',
            'subtotal' => 'float',
        ];
    }

    public function transaction(): BelongsTo
    {
        return $this->belongsTo(Transaction::class, 'id_transaksi', 'id_transaksi');
    }

    public function wasteType(): BelongsTo
    {
        return $this->belongsTo(WasteType::class, 'id_sampah', 'id_sampah');
    }
}
