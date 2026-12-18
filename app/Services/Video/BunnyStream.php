<?php

namespace App\Services\Video;

use App\Exceptions\VideoServiceFailed;
use GuzzleHttp\Psr7\Utils;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\Client\PendingRequest;
use Illuminate\Http\Client\Response;
use Illuminate\Support\Facades\Http;

/**
 * Bunny Stream hosts the course videos. Videos only play through short-lived signed embed links,
 * so a copied link stops working and cannot be shared outside the platform.
 */
class BunnyStream
{
    private const string API = 'https://video.bunnycdn.com/library/';

    private const string EMBED = 'https://iframe.mediadelivery.net/embed/';

    /**
     * Bunny's status codes, by meaning.
     *
     * @var array<int, string>
     */
    private const array STATUSES = [
        0 => 'processing', 1 => 'processing', 2 => 'processing', 3 => 'processing',
        4 => 'ready', 5 => 'failed', 6 => 'failed',
    ];

    public function isConfigured(): bool
    {
        return filled(config('services.bunny.library_id')) && filled(config('services.bunny.api_key'));
    }

    /**
     * @return string The new video's id.
     *
     * @throws VideoServiceFailed
     */
    public function createVideo(string $title): string
    {
        $guid = $this->send(fn (PendingRequest $request) => $request->post($this->libraryUrl('videos'), ['title' => $title]))->json('guid');

        return $guid ?? throw new VideoServiceFailed('Bunny Stream returned no video id.');
    }

    /**
     * @throws VideoServiceFailed
     */
    public function uploadVideo(string $videoId, string $path): void
    {
        // The HTTP client owns the stream from here and closes it when the request is done.
        $this->send(fn (PendingRequest $request) => $request
            ->timeout(3600)
            ->withBody(Utils::streamFor(fopen($path, 'rb')), 'application/octet-stream')
            ->put($this->libraryUrl("videos/{$videoId}")));
    }

    /**
     * @return array{status: string, duration_seconds: ?int}
     *
     * @throws VideoServiceFailed
     */
    public function videoDetails(string $videoId): array
    {
        $video = $this->send(fn (PendingRequest $request) => $request->get($this->libraryUrl("videos/{$videoId}")))->json();

        return [
            'status' => self::STATUSES[$video['status'] ?? 0] ?? 'processing',
            'duration_seconds' => isset($video['length']) ? (int) $video['length'] : null,
        ];
    }

    /**
     * @throws VideoServiceFailed
     */
    public function deleteVideo(string $videoId): void
    {
        $this->send(fn (PendingRequest $request) => $request->delete($this->libraryUrl("videos/{$videoId}")));
    }

    /**
     * An embed link signed with the library's token authentication key: sha256(key + video id + expiry).
     */
    public function signedEmbedUrl(string $videoId, int $validForSeconds = 3600): string
    {
        $expires = now()->addSeconds($validForSeconds)->getTimestamp();
        $token = hash('sha256', config('services.bunny.token_key').$videoId.$expires);

        return self::EMBED.config('services.bunny.library_id')."/{$videoId}?".http_build_query([
            'token' => $token,
            'expires' => $expires,
            'autoplay' => 'false',
            'preload' => 'true',
        ]);
    }

    private function libraryUrl(string $path): string
    {
        return self::API.config('services.bunny.library_id').'/'.$path;
    }

    /**
     * @param  callable(PendingRequest): Response  $call
     *
     * @throws VideoServiceFailed
     */
    private function send(callable $call): Response
    {
        if (! $this->isConfigured()) {
            throw VideoServiceFailed::notConfigured();
        }

        try {
            $response = $call(Http::withHeaders(['AccessKey' => config('services.bunny.api_key')])->acceptJson()->timeout(30));
        } catch (ConnectionException $exception) {
            throw new VideoServiceFailed($exception->getMessage());
        }

        if ($response->failed()) {
            throw new VideoServiceFailed($response->json('Message') ?? "Bunny Stream HTTP {$response->status()}");
        }

        return $response;
    }
}
