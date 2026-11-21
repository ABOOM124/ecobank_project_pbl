<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Pengurus extends Model
{
    protected $table = 'Pengurus';

    protected $primaryKey = 'ID_Pengurus';

    public $timestamps = false;

    protected $fillable = [
        'ID_Pengurus',
        'ID_User',
        'Nama',
        'Email',
        'Password',
        'Role',
    ];

    protected $hidden = ['Password'];

    protected function casts(): array
    {
        return ['Password' => 'hashed'];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class, 'ID_User', 'ID_User');
    }
}
