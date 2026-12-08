<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/**
 * One visitor's views of a project or profile on one day (see App\Services\ViewTracker).
 */
class PageView extends Model
{
    public const SUBJECT_PROJECT = 'project';

    public const SUBJECT_PROFILE = 'profile';

    /** @var list<string> */
    protected $guarded = ['*'];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'viewed_on' => 'date',
            'hits' => 'integer',
        ];
    }
}
