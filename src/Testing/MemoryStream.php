<?php

declare(strict_types=1);

namespace KeruStudio\WhatsAppCloudApi\Testing;

use Psr\Http\Message\StreamInterface;
use RuntimeException;

/**
 * A read-only stream over a string, so fakes need no HTTP library.
 */
final class MemoryStream implements StreamInterface
{
    private int $position = 0;

    public function __construct(private readonly string $contents) {}

    public function __toString(): string
    {
        return $this->contents;
    }

    public function close(): void {}

    public function detach()
    {
        return null;
    }

    public function getSize(): int
    {
        return strlen($this->contents);
    }

    public function tell(): int
    {
        return $this->position;
    }

    public function eof(): bool
    {
        return $this->position >= strlen($this->contents);
    }

    public function isSeekable(): bool
    {
        return true;
    }

    public function seek(int $offset, int $whence = SEEK_SET): void
    {
        $position = match ($whence) {
            SEEK_CUR => $this->position + $offset,
            SEEK_END => strlen($this->contents) + $offset,
            default => $offset,
        };

        if ($position < 0) {
            throw new RuntimeException('Cannot seek before the start of the stream.');
        }

        $this->position = $position;
    }

    public function rewind(): void
    {
        $this->position = 0;
    }

    public function isWritable(): bool
    {
        return false;
    }

    public function write(string $string): int
    {
        throw new RuntimeException('The stream is read-only.');
    }

    public function isReadable(): bool
    {
        return true;
    }

    public function read(int $length): string
    {
        $chunk = substr($this->contents, $this->position, max(0, $length));
        $this->position += strlen($chunk);

        return $chunk;
    }

    public function getContents(): string
    {
        return $this->read(strlen($this->contents));
    }

    public function getMetadata(?string $key = null)
    {
        return $key === null ? [] : null;
    }
}
