<?php

namespace App\Models;

// use Illuminate\Contracts\Auth\MustVerifyEmail;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Support\Facades\Hash;

class User extends Authenticatable
{
    protected $table = 'user';

    protected $primaryKey = 'ID_User';

    public const UPDATED_AT = null;

    /**
     * The attributes that are mass assignable.
     *
     * @var list<string>
     */
    protected $fillable = [
        'name',
        'address',
        'email',
        'phone',
        'district',
        'password_hash',
        'role',
        'payout_bank',
        'payout_account_number',
        'payout_account_name',
        'Total_Saldo',
    ];

    /**
     * The attributes that should be hidden for serialization.
     *
     * @var list<string>
     */
    protected $hidden = [
        'Password',
        'password_hash',
        'remember_token',
        'payout_bank',
        'payout_account_number',
        'payout_account_name',
    ];

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'Password' => 'hashed',
            'Total_Saldo' => 'decimal:2',
            'payout_account_number' => 'encrypted',
            'payout_account_name' => 'encrypted',
        ];
    }

    public function getAuthPasswordName(): string
    {
        return 'Password';
    }

    public function getIdAttribute(): ?int
    {
        return isset($this->attributes['ID_User']) ? (int) $this->attributes['ID_User'] : null;
    }

    public function getNameAttribute(): ?string
    {
        return $this->attributes['Nama'] ?? null;
    }

    public function setNameAttribute(string $value): void
    {
        $this->attributes['Nama'] = $value;
    }

    public function getAddressAttribute(): ?string
    {
        return $this->attributes['Alamat'] ?? null;
    }

    public function setAddressAttribute(?string $value): void
    {
        $this->attributes['Alamat'] = $value;
    }

    public function getEmailAttribute(): ?string
    {
        return $this->attributes['Email'] ?? null;
    }

    public function setEmailAttribute(string $value): void
    {
        $this->attributes['Email'] = $value;
    }

    public function getPasswordHashAttribute(): ?string
    {
        return $this->attributes['Password'] ?? null;
    }

    public function setPasswordHashAttribute(string $value): void
    {
        $this->attributes['Password'] = Hash::isHashed($value) ? $value : Hash::make($value);
    }

    public function getPhoneAttribute(): ?string
    {
        return $this->attributes['Phone'] ?? null;
    }

    public function setPhoneAttribute(?string $value): void
    {
        $this->attributes['Phone'] = $value;
    }

    public function getDistrictAttribute(): ?string
    {
        return $this->attributes['District'] ?? null;
    }

    public function setDistrictAttribute(?string $value): void
    {
        $this->attributes['District'] = $value;
    }

    public function getRoleAttribute(): string
    {
        return $this->attributes['Role'] ?? 'user';
    }

    public function setRoleAttribute(string $value): void
    {
        $this->attributes['Role'] = $value;
    }

    public function transactions(): HasMany
    {
        return $this->hasMany(Transaction::class, 'ID_User', 'ID_User');
    }

    public function pengurus(): HasOne
    {
        return $this->hasOne(Pengurus::class, 'ID_User', 'ID_User');
    }

    public function syncPengurusProfile(): Pengurus
    {
        return Pengurus::updateOrCreate(
            ['ID_User' => $this->id],
            [
                'Nama' => $this->name,
                'Email' => $this->email,
                'Password' => $this->getRawOriginal('Password') ?? $this->getAttributes()['Password'],
                'Role' => $this->role,
            ],
        );
    }

    public function ensurePengurusId(): int
    {
        $pengurusId = $this->pengurus()->value('ID_Pengurus');
        if ($pengurusId !== null) {
            return (int) $pengurusId;
        }

        return (int) $this->syncPengurusProfile()->ID_Pengurus;
    }

    public function getTotalSaldoAttribute(): float
    {
        return (float) ($this->attributes['Total_Saldo'] ?? 0);
    }

    protected static function booted(): void
    {
        static::saved(function (User $user): void {
            if ($user->role !== 'admin') {
                Pengurus::where('ID_User', $user->id)->delete();

                return;
            }

            $user->syncPengurusProfile();
        });
    }
}
