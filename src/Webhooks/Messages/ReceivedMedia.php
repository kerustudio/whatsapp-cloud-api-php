<?php

declare(strict_types=1);

namespace KeruStudio\WhatsAppCloudApi\Webhooks\Messages;

use KeruStudio\WhatsAppCloudApi\Resources\Media;
use KeruStudio\WhatsAppCloudApi\Support\Data;

/**
 * Media a user sent. Download it with {@see Media::download()}
 * by its ID within 7 days; the hash is checked on download.
 */
final readonly class ReceivedMedia
{
    public function __construct(
        public ?string $id,
        public ?string $url,
        public ?string $mimeType,
        public ?string $sha256,
        public ?string $caption,
    ) {}

    /**
     * @param  array<string, mixed>  $data
     */
    public static function from(array $data): self
    {
        return new self(
            Data::string($data, 'id'),
            Data::string($data, 'url'),
            Data::string($data, 'mime_type'),
            Data::string($data, 'sha256'),
            Data::string($data, 'caption'),
        );
    }
}
