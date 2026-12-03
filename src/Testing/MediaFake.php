<?php

declare(strict_types=1);

namespace KeruStudio\WhatsAppCloudApi\Testing;

use KeruStudio\WhatsAppCloudApi\Contracts\Resources\MediaContract;
use KeruStudio\WhatsAppCloudApi\Exceptions\GraphException;
use KeruStudio\WhatsAppCloudApi\Media\Media;
use KeruStudio\WhatsAppCloudApi\Media\MediaFile;
use KeruStudio\WhatsAppCloudApi\Responses\Media\DownloadedMedia;
use KeruStudio\WhatsAppCloudApi\Responses\Media\MediaInfo;
use RuntimeException;

/**
 * Keeps media in memory. Uploaded files can be looked up and downloaded again, and
 * {@see ClientFake::withMedia()} adds media as if a user had sent it.
 */
final class MediaFake implements MediaContract
{
    /** @var array<string, array{contents: string, mimeType: string}> */
    private array $media = [];

    /** @var list<MediaFile> */
    private array $uploads = [];

    /** @var list<string> */
    private array $deleted = [];

    public function upload(MediaFile $file): Media
    {
        $this->uploads[] = $file;
        $id = 'fake-media-'.count($this->uploads);

        $target = fopen('php://memory', 'r+b');

        if ($target === false) {
            throw new RuntimeException('Could not open a memory stream for the upload.');
        }

        $file->copyTo($target);
        rewind($target);
        $this->add($id, (string) stream_get_contents($target), $file->mimeType);
        fclose($target);

        return Media::id($id);
    }

    public function retrieve(string $mediaId): MediaInfo
    {
        $media = $this->media[$mediaId] ?? throw $this->unknown($mediaId);

        return new MediaInfo(
            $mediaId,
            'https://lookaside.fbsbx.com/whatsapp_business/attachments/?mid='.rawurlencode($mediaId),
            $media['mimeType'],
            hash('sha256', $media['contents']),
            strlen($media['contents']),
        );
    }

    public function delete(string $mediaId): void
    {
        if (! isset($this->media[$mediaId])) {
            throw $this->unknown($mediaId);
        }

        unset($this->media[$mediaId]);
        $this->deleted[] = $mediaId;
    }

    public function download(MediaInfo|string $media): DownloadedMedia
    {
        $mediaId = $media instanceof MediaInfo ? $media->id : $this->idFromUrl($media);

        $stored = $this->media[$mediaId] ?? throw $this->unknown($mediaId);

        return new DownloadedMedia(new MemoryStream($stored['contents']), $stored['mimeType'], hash('sha256', $stored['contents']));
    }

    public function add(string $mediaId, string $contents, string $mimeType): void
    {
        $this->media[$mediaId] = ['contents' => $contents, 'mimeType' => $mimeType];
    }

    /**
     * @return list<MediaFile>
     */
    public function uploads(): array
    {
        return $this->uploads;
    }

    /**
     * @return list<string>
     */
    public function deleted(): array
    {
        return $this->deleted;
    }

    /**
     * The media ID from a URL {@see retrieve()} gave, or the argument itself when it is an ID.
     */
    private function idFromUrl(string $media): string
    {
        parse_str((string) parse_url($media, PHP_URL_QUERY), $query);

        return isset($query['mid']) && is_string($query['mid']) ? $query['mid'] : $media;
    }

    private function unknown(string $mediaId): GraphException
    {
        return GraphException::from([
            'message' => "Unsupported get request. Object with ID '{$mediaId}' does not exist.",
            'type' => 'GraphMethodException',
            'code' => 100,
            'error_subcode' => 33,
        ], 400);
    }
}
