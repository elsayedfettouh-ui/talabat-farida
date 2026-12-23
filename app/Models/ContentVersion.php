<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/** One saved version of an editable store text (docs/15-pre-launch.md, part 13, D-335). Never edited, never deleted. */
class ContentVersion extends Model
{
    public const UPDATED_AT = null;

    protected $fillable = ['key', 'version', 'body', 'restored_from'];

    protected function casts(): array
    {
        return [
            'body' => 'array',
            'version' => 'integer',
            'restored_from' => 'integer',
        ];
    }

    public function admin(): BelongsTo
    {
        return $this->belongsTo(Admin::class)->withTrashed();
    }
}
