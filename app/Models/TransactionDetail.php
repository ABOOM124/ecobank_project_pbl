<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class TransactionDetail extends Model
{
    protected $table = 'Detail_Transaksi';

    protected $primaryKey = 'ID_Detail_Transaksi';

    public $timestamps = false;

    protected $fillable = [
        'ID_Transaksi',
        'ID_Sampah',
        'Berat_Kg',
        'Harga_Saat_Transaksi',
        'Subtotal',
    ];

    protected function casts(): array
    {
        return [
            'Berat_Kg' => 'float',
            'Harga_Saat_Transaksi' => 'float',
            'Subtotal' => 'float',
        ];
    }

    public function transaction(): BelongsTo
    {
        return $this->belongsTo(Transaction::class, 'ID_Transaksi', 'ID_Transaksi');
    }

    public function wasteType(): BelongsTo
    {
        return $this->belongsTo(WasteType::class, 'ID_Sampah', 'ID_Sampah');
    }
}
