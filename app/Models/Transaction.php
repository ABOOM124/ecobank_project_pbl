<?php

namespace App\Models;

use App\Services\AvailableBalanceService;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Database\Eloquent\Relations\HasOneThrough;

class Transaction extends Model
{
    protected $fillable = [
        'transaction_code',
        'request_group_code',
        'customer_name',
        'user_id',
        'manager_id',
        'delivery_method',
        'pickup_address',
        'process_stage',
        'status',
    ];

    public function detail(): HasOne
    {
        return $this->hasOne(TransactionDetail::class);
    }

    public function wasteType(): HasOneThrough
    {
        return $this->hasOneThrough(
            WasteType::class,
            TransactionDetail::class,
            'transaction_id',
            'id',
            'id',
            'waste_type_id',
        );
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function manager(): BelongsTo
    {
        return $this->belongsTo(Manager::class);
    }

    protected static function booted(): void
    {
        static::saved(function (Transaction $transaction): void {
            if ($transaction->user_id !== null) {
                app(AvailableBalanceService::class)->syncStoredBalance((int) $transaction->user_id);
            }
        });
    }
}
