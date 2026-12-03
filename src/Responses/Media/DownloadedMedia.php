<?php

declare(strict_types=1);

namespace KeruStudio\WhatsAppCloudApi\Responses\Media;

use KeruStudio\WhatsAppCloudApi\Exceptions\MediaIntegrityFailure;
use Psr\Http\Message\StreamInterface;
use RuntimeException;

/**
 * A downloaded media file. When Meta reported a SHA-256 hash for it, reading or saving the
 * file checks the hash, which Meta gives as hex in some places and as base64 in others.
 */
final readonly class DownloadedMedia
{
    private const CHUNK_SIZE = 1_048_576;

    public function __construct(
        public StreamInterface $stream,
        public ?string $mimeType,
        public ?string $sha256 = null,
    ) {}

    public function contents(): string
    {
        $this->rewind();
        $contents = $this->stream->getContents();

        $this->verify(hash('sha256', $contents, true));

        return $contents;
    }

    /**
     * Writes the file to the path, and removes it again if the hash doesn't match.
     */
    public function saveTo(string $path): void
    {
        $target = fopen($path, 'wb');

        if ($target === false) {
            throw new RuntimeException("Could not open [{$path}] for writing.");
        }

        $hash = hash_init('sha256');
        $this->rewind();

        try {
            while (! $this->stream->eof()) {
                $chunk = $this->stream->read(self::CHUNK_SIZE);
                hash_update($hash, $chunk);
                fwrite($target, $chunk);
            }
        } finally {
            fclose($target);
        }

        try {
            $this->verify(hash_final($hash, true));
        } catch (MediaIntegrityFailure $failure) {
            unlink($path);

            throw $failure;
        }
    }

    private function verify(string $digest): void
    {
        if ($this->sha256 === null) {
            return;
        }

        $hex = bin2hex($digest);

        if (strcasecmp($this->sha256, $hex) !== 0 && $this->sha256 !== base64_encode($digest)) {
            throw MediaIntegrityFailure::hashMismatch($this->sha256, $hex);
        }
    }

    private function rewind(): void
    {
        if ($this->stream->isSeekable()) {
            $this->stream->rewind();
        }
    }
}
