<?php

namespace App\Models;

use App\Enums\MerchantPermission;
use App\Mail\StoreMessage;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Support\Facades\Mail;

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

    /** The forgotten-password link by email, valid 60 minutes (docs/14-egypt.md, part 3, D-224). */
    public function sendPasswordResetNotification($token): void
    {
        Mail::to($this->email)->send(new StoreMessage(
            __('mail.reset.title'),
            [__('mail.reset.text'), __('mail.reset.ignore')],
            route('merchant.password.reset', ['token' => $token, 'email' => $this->email]),
            __('mail.reset.button'),
        ));
    }
}
