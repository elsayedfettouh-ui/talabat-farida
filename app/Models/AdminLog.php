<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use LogicException;

/**
 * One super admin action (docs/08-admin.md, part 5, D-107).
 * Rows are only ever added: updating or deleting one throws.
 */
class AdminLog extends Model
{
    public const UPDATED_AT = null;

    protected $fillable = ['action', 'subject_type', 'subject_id', 'changes', 'reason'];

    protected function casts(): array
    {
        return ['changes' => 'array', 'created_at' => 'datetime'];
    }

    protected static function booted(): void
    {
        static::updating(fn () => throw new LogicException('Admin log rows cannot be changed.'));
        static::deleting(fn () => throw new LogicException('Admin log rows cannot be deleted.'));
    }

    public function admin(): BelongsTo
    {
        return $this->belongsTo(Admin::class)->withTrashed();
    }
}
