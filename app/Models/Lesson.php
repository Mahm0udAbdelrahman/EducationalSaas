<?php

namespace App\Models;

use Database\Factories\LessonFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * One recorded video of a course, hosted on Bunny Stream. Free previews play without buying the course.
 *
 * @property string|null $bunny_video_id
 * @property string|null $video_status
 */
#[Fillable(['course_id', 'title', 'description', 'sort_order', 'bunny_video_id', 'video_status', 'duration_seconds', 'is_free_preview'])]
class Lesson extends Model
{
    /** @use HasFactory<LessonFactory> */
    use HasFactory;

    /**
     * @return BelongsTo<Course, $this>
     */
    public function course(): BelongsTo
    {
        return $this->belongsTo(Course::class);
    }

    public function hasVideo(): bool
    {
        return filled($this->bunny_video_id);
    }

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'is_free_preview' => 'boolean',
        ];
    }
}
