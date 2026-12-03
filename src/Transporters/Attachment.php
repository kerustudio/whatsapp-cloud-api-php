<?php

declare(strict_types=1);

namespace KeruStudio\WhatsAppCloudApi\Transporters;

/**
 * A file part of a multipart form that is not WhatsApp media, such as a Flow JSON asset.
 */
final readonly class Attachment
{
    public function __construct(
        public string $filename,
        public string $mimeType,
        public string $contents,
    ) {}
}
