<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/** A product image on the public disk, shared by all variants (D-068, D-078). */
class ProductImage extends Model
{
    protected $fillable = ['path', 'position'];

    public function product(): BelongsTo
    {
        return $this->belongsTo(Product::class);
    }
}
