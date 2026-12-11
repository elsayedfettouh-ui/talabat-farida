<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Foundation\Auth\User as Authenticatable;

/** Registered buyer, guard "customer" (docs/03-database.md, table 5), signed in with Google (docs/14-egypt.md, part 2). */
class Customer extends Authenticatable
{
    use SoftDeletes;

    protected $fillable = ['phone', 'name', 'email', 'google_id'];

    protected $hidden = ['remember_token'];

    public function addresses(): HasMany
    {
        return $this->hasMany(CustomerAddress::class);
    }

    public function orders(): HasMany
    {
        return $this->hasMany(Order::class);
    }
}
