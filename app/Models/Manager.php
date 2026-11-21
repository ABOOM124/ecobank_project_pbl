<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Manager extends Model
{
    public $timestamps = false;

    protected $fillable = [
        'id',
        'user_id',
        'name',
        'email',
        'password',
        'role',
    ];

    protected $hidden = ['password'];

    protected function casts(): array
    {
        return ['password' => 'hashed'];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }
}
