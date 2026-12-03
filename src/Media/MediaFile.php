<?php

declare(strict_types=1);

namespace KeruStudio\WhatsAppCloudApi\Media;

use KeruStudio\WhatsAppCloudApi\Exceptions\InvalidMedia;
use Psr\Http\Message\StreamInterface;
use RuntimeException;

/**
 * A file to upload: a path on disk, a string of bytes, or a PSR-7 stream. The MIME type is
 * taken from the file extension unless given, and must be one WhatsApp supports.
 */
final readonly class MediaFile
{
    private const CHUNK_SIZE = 1_048_576;

    private function __construct(
        public string $filename,
        public string $mimeType,
        private string|StreamInterface $source,
        private bool $sourceIsPath = false,
    ) {}

    public static function fromPath(string $path, ?string $mimeType = null): self
    {
        if (! is_file($path) || ! is_readable($path)) {
            throw InvalidMedia::unreadable($path);
        }

        $filename = basename($path);

        return new self($filename, self::mimeType($filename, $mimeType), $path, sourceIsPath: true);
    }

    public static function fromContents(string $contents, string $filename, ?string $mimeType = null): self
    {
        return new self($filename, self::mimeType($filename, $mimeType), $contents);
    }

    public static function fromStream(StreamInterface $stream, string $filename, ?string $mimeType = null): self
    {
        return new self($filename, self::mimeType($filename, $mimeType), $stream);
    }

    /**
     * The file's size in bytes.
     */
    public function size(): int
    {
        if ($this->source instanceof StreamInterface) {
            return $this->source->getSize() ?? $this->measure();
        }

        if ($this->sourceIsPath) {
            $size = filesize($this->source);

            return $size === false ? throw InvalidMedia::unreadable($this->source) : $size;
        }

        return strlen($this->source);
    }

    /**
     * @param  resource  $target
     */
    public function copyTo($target): void
    {
        if ($this->source instanceof StreamInterface) {
            $this->copyStream($this->source, $target);

            return;
        }

        if ($this->sourceIsPath) {
            $this->copyFile($this->source, $target);

            return;
        }

        fwrite($target, $this->source);
    }

    private function measure(): int
    {
        $count = fopen('php://memory', 'r+b');

        if ($count === false) {
            throw new RuntimeException('Could not open a stream to measure the file.');
        }

        try {
            $this->copyTo($count);

            return (int) ftell($count);
        } finally {
            fclose($count);
        }
    }

    /**
     * @param  resource  $target
     */
    private function copyStream(StreamInterface $stream, $target): void
    {
        if ($stream->isSeekable()) {
            $stream->rewind();
        }

        while (! $stream->eof()) {
            fwrite($target, $stream->read(self::CHUNK_SIZE));
        }
    }

    /**
     * @param  resource  $target
     */
    private function copyFile(string $path, $target): void
    {
        $source = fopen($path, 'rb');

        if ($source === false) {
            throw InvalidMedia::unreadable($path);
        }

        try {
            stream_copy_to_stream($source, $target);
        } finally {
            fclose($source);
        }
    }

    private static function mimeType(string $filename, ?string $mimeType): string
    {
        $mimeType ??= SupportedMediaTypes::forFilename($filename) ?? throw InvalidMedia::unknownType($filename);

        if (! SupportedMediaTypes::isSupported($mimeType)) {
            throw InvalidMedia::unsupportedType($mimeType);
        }

        return strtolower($mimeType);
    }
}
