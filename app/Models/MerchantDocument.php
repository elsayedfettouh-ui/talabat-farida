<?php

namespace App\Models;

use App\Enums\DocumentType;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/** A registration file, stored on the private disk (docs/03-database.md, table 3). */
class MerchantDocument extends Model
{
    protected $fillable = ['type', 'path', 'original_name', 'size'];

    protected function casts(): array
    {
        return ['type' => DocumentType::class, 'size' => 'integer'];
    }

    public function merchant(): BelongsTo
    {
        return $this->belongsTo(Merchant::class);
    }
}
