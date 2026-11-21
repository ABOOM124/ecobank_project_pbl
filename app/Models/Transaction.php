<?php

namespace App\Models;

use App\Services\AvailableBalanceService;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Database\Eloquent\Relations\HasOneThrough;
use Illuminate\Support\Carbon;

class Transaction extends Model
{
    protected $table = 'Transaksi';

    protected $primaryKey = 'ID_Transaksi';

    public const CREATED_AT = 'Tanggal';

    protected $with = ['detail'];

    protected $fillable = [
        'transaction_code',
        'request_group_code',
        'customer_name',
        'user_id',
        'managed_by',
        'waste_type_id',
        'weight_kg',
        'total_value',
        'delivery_method',
        'pickup_address',
        'unit_price',
        'process_stage',
        'status',
    ];

    private array $pendingDetailAttributes = [];

    public function setAttribute($key, $value)
    {
        if (in_array($key, ['waste_type_id', 'weight_kg', 'total_value', 'unit_price'], true)) {
            $this->pendingDetailAttributes[$key] = $value;

            return $this;
        }

        if ($key === 'id') {
            $key = 'ID_Transaksi';
        } elseif ($key === 'user_id') {
            $key = 'ID_User';
        } elseif ($key === 'managed_by') {
            $key = 'ID_Pengurus';
        } elseif ($key === 'created_at') {
            $key = 'Tanggal';
        }

        return parent::setAttribute($key, $value);
    }

    protected function casts(): array
    {
        return [
            'Berat_Kg' => 'float',
            'Subtotal' => 'integer',
            'Harga_Saat_Transaksi' => 'integer',
        ];
    }

    public function getIdAttribute(): ?int
    {
        return isset($this->attributes['ID_Transaksi']) ? (int) $this->attributes['ID_Transaksi'] : null;
    }

    public function getUserIdAttribute(): ?int
    {
        return isset($this->attributes['ID_User']) ? (int) $this->attributes['ID_User'] : null;
    }

    public function getManagedByAttribute(): ?int
    {
        return isset($this->attributes['ID_Pengurus']) ? (int) $this->attributes['ID_Pengurus'] : null;
    }

    public function getCreatedAtAttribute(): ?Carbon
    {
        return isset($this->attributes['Tanggal']) ? $this->asDateTime($this->attributes['Tanggal']) : null;
    }

    public function setCreatedAtAttribute($value): void
    {
        $this->attributes['Tanggal'] = $value;
    }

    public function getWasteTypeIdAttribute(): ?int
    {
        return isset($this->pendingDetailAttributes['waste_type_id'])
            ? (int) $this->pendingDetailAttributes['waste_type_id']
            : ($this->detail?->ID_Sampah === null ? null : (int) $this->detail->ID_Sampah);
    }

    public function getWeightKgAttribute(): float
    {
        return (float) ($this->pendingDetailAttributes['weight_kg'] ?? $this->detail?->Berat_Kg ?? 0);
    }

    public function getTotalValueAttribute(): int
    {
        return (int) ($this->pendingDetailAttributes['total_value'] ?? $this->detail?->Subtotal ?? 0);
    }

    public function getUnitPriceAttribute(): ?int
    {
        $value = $this->pendingDetailAttributes['unit_price'] ?? $this->detail?->Harga_Saat_Transaksi;

        return $value === null ? null : (int) $value;
    }

    public function detail(): HasOne
    {
        return $this->hasOne(TransactionDetail::class, 'ID_Transaksi', 'ID_Transaksi');
    }

    public function wasteType(): HasOneThrough
    {
        return $this->hasOneThrough(
            WasteType::class,
            TransactionDetail::class,
            'ID_Transaksi',
            'ID_Sampah',
            'ID_Transaksi',
            'ID_Sampah',
        );
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class, 'ID_User', 'ID_User');
    }

    protected static function booted(): void
    {
        static::saved(function (Transaction $transaction): void {
            if ($transaction->pendingDetailAttributes !== []) {
                $detailAttributes = $transaction->pendingDetailAttributes;
                $transaction->pendingDetailAttributes = [];
                $transaction->detail()->updateOrCreate(
                    ['ID_Transaksi' => $transaction->getKey()],
                    [
                        'ID_Sampah' => $detailAttributes['waste_type_id']
                            ?? $transaction->detail?->ID_Sampah,
                        'Berat_Kg' => $detailAttributes['weight_kg']
                            ?? $transaction->detail?->Berat_Kg
                            ?? 0,
                        'Harga_Saat_Transaksi' => $detailAttributes['unit_price']
                            ?? $transaction->detail?->Harga_Saat_Transaksi
                            ?? 0,
                        'Subtotal' => $detailAttributes['total_value']
                            ?? $transaction->detail?->Subtotal
                            ?? 0,
                    ],
                );
                $transaction->unsetRelation('detail');
            }

            if ($transaction->user_id !== null) {
                app(AvailableBalanceService::class)->syncStoredBalance($transaction->user_id);
            }
        });
    }
}
