<?php

declare(strict_types=1);

namespace KeruStudio\WhatsAppCloudApi\Testing;

use KeruStudio\WhatsAppCloudApi\Contracts\Resources\UploadsContract;
use KeruStudio\WhatsAppCloudApi\Exceptions\InvalidMedia;
use KeruStudio\WhatsAppCloudApi\Exceptions\InvalidRequest;
use KeruStudio\WhatsAppCloudApi\Media\MediaFile;
use KeruStudio\WhatsAppCloudApi\Resources\Uploads;
use PHPUnit\Framework\Assert;

/**
 * Hands out handles such as `fake-handle-1` and remembers what was uploaded.
 */
final class UploadsFake implements UploadsContract
{
    /** @var array<string, MediaFile> files by session ID */
    private array $sessions = [];

    /** @var list<MediaFile> */
    private array $uploaded = [];

    public function upload(MediaFile $file): string
    {
        return $this->transfer($this->start($file), $file);
    }

    public function start(MediaFile $file): string
    {
        if (! in_array($file->mimeType, Uploads::SUPPORTED_TYPES, true)) {
            throw InvalidMedia::notResumable($file->mimeType, Uploads::SUPPORTED_TYPES);
        }

        $id = 'upload:fake-session-'.(count($this->sessions) + 1);
        $this->sessions[$id] = $file;

        return $id;
    }

    public function transfer(string $sessionId, MediaFile $file, int $offset = 0): string
    {
        if (! isset($this->sessions[$sessionId])) {
            throw FakeErrors::unknownObject($sessionId);
        }

        if ($offset < 0 || $offset > $file->size()) {
            throw InvalidRequest::outOfRange('file offset', $offset, 0, $file->size());
        }

        $this->uploaded[] = $file;

        return 'fake-handle-'.count($this->uploaded);
    }

    /**
     * Sessions in the fake never break off, so nothing has been received until a transfer.
     */
    public function offset(string $sessionId): int
    {
        if (! isset($this->sessions[$sessionId])) {
            throw FakeErrors::unknownObject($sessionId);
        }

        return 0;
    }

    public function resume(string $sessionId, MediaFile $file): string
    {
        return $this->transfer($sessionId, $file, $this->offset($sessionId));
    }

    /**
     * @param  (callable(MediaFile): bool)|null  $callback
     */
    public function assertUploaded(?callable $callback = null): void
    {
        $matches = $callback === null ? $this->uploaded : array_filter($this->uploaded, $callback);

        Assert::assertNotEmpty($matches, 'No matching file was uploaded with the Resumable Upload API.');
    }
}
