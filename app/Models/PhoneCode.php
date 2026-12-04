<?php

namespace App\Models;

use App\Enums\CodeGuard;
use Illuminate\Database\Eloquent\Model;

/** A hashed one-time sign-in code (docs/03-database.md, table 7). Lifetime and attempts are set in section 12. */
class PhoneCode extends Model
{
    protected $fillable = ['phone', 'guard', 'code_hash', 'expires_at'];

    protected $hidden = ['code_hash'];

    protected function casts(): array
    {
        return [
            'guard' => CodeGuard::class,
            'expires_at' => 'datetime',
            'used_at' => 'datetime',
            'attempts' => 'integer',
        ];
    }
}
