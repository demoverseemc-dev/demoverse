<?php

namespace App\Models;

use App\Support\Media;
use Database\Factories\PortfolioItemFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable(['category_id', 'title', 'description', 'image_path', 'image_width', 'image_height', 'created_on', 'is_public'])]
class PortfolioItem extends Model
{
    /** @use HasFactory<PortfolioItemFactory> */
    use HasFactory;

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'created_on' => 'date',
            'is_public' => 'boolean',
        ];
    }

    /** @return BelongsTo<User, $this> */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    /** @return BelongsTo<Category, $this> */
    public function category(): BelongsTo
    {
        return $this->belongsTo(Category::class);
    }

    /**
     * Items visible to the given viewer: public ones, plus the viewer's own.
     *
     * @param  Builder<PortfolioItem>  $query
     */
    public function scopeVisibleTo(Builder $query, ?User $viewer): void
    {
        $query->where(function (Builder $query) use ($viewer) {
            $query->where('is_public', true);

            if ($viewer) {
                $query->orWhere('user_id', $viewer->id);
            }
        });
    }

    public function imageUrl(): ?string
    {
        return Media::url($this->image_path);
    }
}
