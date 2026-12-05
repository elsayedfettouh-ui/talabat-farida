<?php

namespace App\Models;

use App\Enums\MerchantPermission;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Foundation\Auth\User as Authenticatable;

/** Merchant owner or staff account, guard "merchant" (docs/03-database.md, table 4). */
class MerchantUser extends Authenticatable
{
    use SoftDeletes;

    protected $fillable = ['name', 'email', 'phone', 'password', 'permissions'];

    protected $hidden = ['password', 'remember_token'];

    protected function casts(): array
    {
        return [
            'password' => 'hashed',
            'is_primary' => 'boolean',
            'must_change_password' => 'boolean',
            'permissions' => 'array',
        ];
    }

    public function merchant(): BelongsTo
    {
        return $this->belongsTo(Merchant::class);
    }

    /** The primary account sees everything; staff see what the merchant allowed (D-053). */
    public function allows(MerchantPermission $permission): bool
    {
        return $this->is_primary || in_array($permission->value, $this->permissions ?? [], true);
    }
}
