<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/** A saved buyer address (D-063). */
class CustomerAddress extends Model
{
    protected $fillable = ['name', 'phone', 'city', 'area', 'address'];

    public function customer(): BelongsTo
    {
        return $this->belongsTo(Customer::class);
    }
}
