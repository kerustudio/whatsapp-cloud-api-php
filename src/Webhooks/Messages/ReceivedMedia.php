<?php

declare(strict_types=1);

namespace KeruStudio\WhatsAppCloudApi\Webhooks\Messages;

use KeruStudio\WhatsAppCloudApi\Exceptions\UnexpectedResponse;
use KeruStudio\WhatsAppCloudApi\Resources\Media;
use KeruStudio\WhatsAppCloudApi\Support\Data;

/**
 * Media a user sent. Pass it to {@see Media::download()} within 7 days; the hash is
 * checked on download.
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

    /**
     * The media ID, or the download URL when Meta sent no ID.
     */
    public function reference(): string
    {
        return $this->id ?? $this->url ?? throw UnexpectedResponse::missing('media ID', ['mime_type' => $this->mimeType, 'sha256' => $this->sha256]);
    }
}
