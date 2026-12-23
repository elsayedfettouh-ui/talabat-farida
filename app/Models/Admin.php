<?php

namespace App\Models;

use App\Enums\AdminPermission;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Foundation\Auth\User as Authenticatable;

/**
 * An account of the /admin panel, guard "admin" (docs/03-database.md, table 1): a super admin
 * (is_primary) or a staff account with some permissions (docs/08-admin.md, part 6.1, D-509).
 */
class Admin extends Authenticatable
{
    use SoftDeletes;

    // is_primary is set by hand only, never from a form.
    protected $fillable = ['name', 'email', 'password', 'permissions'];

    protected $hidden = ['password', 'two_factor_secret', 'two_factor_recovery_codes', 'remember_token'];

    protected function casts(): array
    {
        return [
            'password' => 'hashed',
            'is_primary' => 'boolean',
            'permissions' => 'array',
            'must_change_password' => 'boolean',
            'suspended_at' => 'datetime',
            'two_factor_secret' => 'encrypted',
            'two_factor_recovery_codes' => 'encrypted:array',
            'two_factor_confirmed_at' => 'datetime',
        ];
    }

    /** A super admin, with everything open: from admin:create and AdminSeeder only. */
    public static function createPrimary(array $attributes): self
    {
        $admin = new self($attributes);
        $admin->forceFill(['is_primary' => true])->save();

        return $admin;
    }

    /** The super admin sees everything; staff see what the super admin allowed. */
    public function allows(AdminPermission $permission): bool
    {
        return $this->is_primary || in_array($permission->value, $this->permissions ?? [], true);
    }

    /** Not suspended, and the first password was changed: the panel opens for this account. */
    public function ready(): bool
    {
        return $this->suspended_at === null && ! $this->must_change_password;
    }

    /** Signed in fully only after the second step (D-045). */
    public function hasTwoFactor(): bool
    {
        return $this->two_factor_confirmed_at !== null;
    }

    public function reviewedRevisions(): HasMany
    {
        return $this->hasMany(ProductRevision::class, 'reviewed_by');
    }
}
