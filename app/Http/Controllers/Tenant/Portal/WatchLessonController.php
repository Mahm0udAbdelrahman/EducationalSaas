<?php

namespace App\Http\Controllers\Tenant\Portal;

use App\Attributes\CurrentTenant;
use App\Http\Controllers\Controller;
use App\Models\Lesson;
use App\Models\Student;
use App\Models\Tenant;
use App\Models\User;
use App\Services\Video\BunnyStream;
use Illuminate\Contracts\View\View;
use Illuminate\Http\Request;

/**
 * Plays a lesson through a Bunny embed link that expires within the hour. The viewer's name and number
 * float over the video, so a screen recording shows who leaked it.
 */
class WatchLessonController extends Controller
{
    private const int LINK_VALID_FOR_SECONDS = 3600;

    public function __invoke(Request $request, Student $student, Lesson $lesson, BunnyStream $bunny, #[CurrentTenant] Tenant $tenant): View
    {
        /** @var User $user */
        $user = $request->user();

        abort_unless($user->follows($student), 404);
        abort_unless($lesson->is_free_preview || $lesson->course->activePurchaseOf($student) !== null, 403, __('Buy the course to watch this lesson.'));
        abort_unless($lesson->hasVideo(), 404);

        return view('portal.lesson', [
            'tenant' => $tenant,
            'student' => $student,
            'lesson' => $lesson,
            'course' => $lesson->course->load('lessons'),
            'embedUrl' => $bunny->signedEmbedUrl($lesson->bunny_video_id, self::LINK_VALID_FOR_SECONDS),
            'watermark' => "{$user->name} — {$user->phone}",
        ]);
    }
}
