<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class WasteType extends Model
{
    protected $table = 'Sampah';

    protected $primaryKey = 'ID_Sampah';

    protected $fillable = ['name', 'category', 'price', 'is_active'];

    protected function casts(): array
    {
        return [
            'is_active' => 'boolean',
        ];
    }

    public function transactions(): HasMany
    {
        return $this->hasMany(TransactionDetail::class, 'ID_Sampah', 'ID_Sampah');
    }

    public function getIdAttribute(): ?int
    {
        return isset($this->attributes['ID_Sampah']) ? (int) $this->attributes['ID_Sampah'] : null;
    }

    public function getNameAttribute(): ?string
    {
        return $this->attributes['Jenis_Sampah'] ?? null;
    }

    public function setNameAttribute(string $value): void
    {
        $this->attributes['Jenis_Sampah'] = $value;
    }

    public function getPriceAttribute(): ?float
    {
        return isset($this->attributes['Harga_Per_Kg']) ? (float) $this->attributes['Harga_Per_Kg'] : null;
    }

    public function setPriceAttribute(int|float|string $value): void
    {
        $this->attributes['Harga_Per_Kg'] = $value;
    }
}
