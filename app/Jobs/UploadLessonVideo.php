<?php

namespace App\Jobs;

use App\Exceptions\VideoServiceFailed;
use App\Models\Lesson;
use App\Services\Video\BunnyStream;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;
use Illuminate\Queue\Attributes\Timeout;
use Illuminate\Queue\Attributes\Tries;
use Illuminate\Support\Facades\Storage;
use Throwable;

/**
 * Sends a lesson video uploaded to the dashboard on to Bunny Stream, then deletes the local copy.
 */
#[Tries(2)]
#[Timeout(3600)]
class UploadLessonVideo implements ShouldQueue
{
    use Queueable;

    public function __construct(public Lesson $lesson, public string $localPath) {}

    /**
     * @throws VideoServiceFailed
     */
    public function handle(BunnyStream $bunny): void
    {
        $this->lesson->bunny_video_id ??= $bunny->createVideo($this->lesson->title);
        $this->lesson->update(['bunny_video_id' => $this->lesson->bunny_video_id, 'video_status' => 'uploading']);

        $bunny->uploadVideo($this->lesson->bunny_video_id, Storage::disk('local')->path($this->localPath));

        $this->lesson->update(['video_status' => 'processing']);
        Storage::disk('local')->delete($this->localPath);
    }

    public function failed(?Throwable $exception): void
    {
        $this->lesson->update(['video_status' => 'failed']);
        Storage::disk('local')->delete($this->localPath);
    }
}
