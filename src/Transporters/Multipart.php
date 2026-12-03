<?php

declare(strict_types=1);

namespace KeruStudio\WhatsAppCloudApi\Transporters;

use KeruStudio\WhatsAppCloudApi\Media\MediaFile;

/**
 * A multipart/form-data body, written to a stream so large files never sit in memory whole.
 */
final readonly class Multipart
{
    public string $boundary;

    /**
     * @param  array<string, string>  $fields
     * @param  array<string, MediaFile|Attachment>  $files
     */
    public function __construct(
        public array $fields = [],
        public array $files = [],
    ) {
        $this->boundary = 'whatsapp-'.bin2hex(random_bytes(16));
    }

    public function contentType(): string
    {
        return 'multipart/form-data; boundary='.$this->boundary;
    }

    /**
     * Writes the body to the stream and leaves it rewound.
     *
     * @param  resource  $stream
     */
    public function writeTo($stream): void
    {
        foreach ($this->fields as $name => $value) {
            fwrite($stream, $this->partHeader($name)."\r\n".$value."\r\n");
        }

        foreach ($this->files as $name => $file) {
            fwrite($stream, $this->partHeader($name, $file->filename)."Content-Type: {$file->mimeType}\r\n\r\n");
            if ($file instanceof MediaFile) {
                $file->copyTo($stream);
            } else {
                fwrite($stream, $file->contents);
            }
            fwrite($stream, "\r\n");
        }

        fwrite($stream, "--{$this->boundary}--\r\n");
        rewind($stream);
    }

    private function partHeader(string $name, ?string $filename = null): string
    {
        $disposition = 'form-data; name="'.$this->quote($name).'"';

        if ($filename !== null) {
            $disposition .= '; filename="'.$this->quote($filename).'"';
        }

        return "--{$this->boundary}\r\nContent-Disposition: {$disposition}\r\n";
    }

    private function quote(string $value): string
    {
        return str_replace(['\\', '"', "\r", "\n"], ['\\\\', '\\"', '', ''], $value);
    }
}
