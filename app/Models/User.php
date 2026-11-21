<?php

namespace App\Models;

use App\Services\AvailableBalanceService;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Foundation\Auth\User as Authenticatable;

class User extends Authenticatable
{
    protected $fillable = [
        'name',
        'address',
        'email',
        'phone',
        'district',
        'password',
        'role',
        'payout_bank',
        'payout_account_number',
        'payout_account_name',
        'total_balance',
    ];

    protected $hidden = [
        'password',
        'remember_token',
        'payout_bank',
        'payout_account_number',
        'payout_account_name',
    ];

    protected function casts(): array
    {
        return [
            'password' => 'hashed',
            'total_balance' => 'decimal:2',
            'payout_account_number' => 'encrypted',
            'payout_account_name' => 'encrypted',
        ];
    }

    public function transactions(): HasMany
    {
        return $this->hasMany(Transaction::class);
    }

    public function manager(): HasOne
    {
        return $this->hasOne(Manager::class);
    }

    protected static function booted(): void
    {
        static::saved(function (User $user): void {
            if ($user->role !== 'admin') {
                Manager::where('user_id', $user->id)->delete();

                return;
            }

            Manager::updateOrCreate(
                ['user_id' => $user->id],
                [
                    'id' => $user->id,
                    'name' => $user->name,
                    'email' => $user->email,
                    'password' => $user->getAuthPassword(),
                    'role' => $user->role,
                ],
            );
        });

        static::saved(function (User $user): void {
            app(AvailableBalanceService::class)->syncStoredBalance((int) $user->id);
        });
    }
}
