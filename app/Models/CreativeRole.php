<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Support\Collection;

/**
 * A creative specialization (Animator, Illustrator, …). A profile can have several.
 * Slugs match the values of App\Enums\CreativeRole.
 */
#[Fillable(['name', 'slug', 'sort_order'])]
class CreativeRole extends Model
{
    /** @return BelongsToMany<Profile, $this> */
    public function profiles(): BelongsToMany
    {
        return $this->belongsToMany(Profile::class)->withTimestamps();
    }

    /**
     * @param  Builder<CreativeRole>  $query
     */
    public function scopeOrdered(Builder $query): void
    {
        $query->orderBy('sort_order')->orderBy('id');
    }

    /**
     * All roles, ordered, for building form controls.
     *
     * @return Collection<int, CreativeRole>
     */
    public static function allOrdered(): Collection
    {
        return static::query()->ordered()->get(['id', 'name', 'slug']);
    }
}
