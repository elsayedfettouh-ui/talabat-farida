<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

/** Category, managed by the super admin only (D-047). */
class Category extends Model
{
    use SoftDeletes;

    protected $fillable = ['name', 'slug', 'art', 'sort_order'];

    public function products(): HasMany
    {
        return $this->hasMany(Product::class);
    }
}
