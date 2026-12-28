<?php

namespace App\Models;

use App\Support\Language;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

/** Category, managed by the super admin only (D-047). */
class Category extends Model
{
    use SoftDeletes;

    protected $fillable = ['name', 'name_en', 'slug', 'art', 'sort_order'];

    /** Its English name on an English page, or the Arabic one until it is written (docs/15-pre-launch.md, part 54). */
    public function shownName(): string
    {
        return (Language::english() ? $this->name_en : null) ?: $this->name;
    }

    public function products(): HasMany
    {
        return $this->hasMany(Product::class);
    }
}
