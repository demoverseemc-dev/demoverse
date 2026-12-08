<?php

namespace App\Models;

use App\Support\Media;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * A file uploaded ahead of a form submission (so the browser can report real progress).
 * Forms reference an upload by id; App\Services\UploadService::claim() verifies ownership and kind.
 */
#[Fillable(['user_id', 'kind', 'disk', 'path', 'original_name', 'mime', 'size', 'width', 'height', 'attached_at'])]
class Upload extends Model
{
    use HasUuids;

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'attached_at' => 'datetime',
            'size' => 'integer',
            'width' => 'integer',
            'height' => 'integer',
        ];
    }

    /** @return BelongsTo<User, $this> */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function url(): ?string
    {
        return Media::url($this->path, $this->disk);
    }
}
