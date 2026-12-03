<?php

declare(strict_types=1);

namespace KeruStudio\WhatsAppCloudApi\Responses\Media;

use KeruStudio\WhatsAppCloudApi\Exceptions\UnexpectedResponse;
use KeruStudio\WhatsAppCloudApi\Support\Data;

/**
 * An uploaded or received media asset. Its URL works for 5 minutes, and only with the access token.
 */
final readonly class MediaInfo
{
    public function __construct(
        public string $id,
        public string $url,
        public ?string $mimeType,
        public ?string $sha256,
        public ?int $fileSize,
    ) {}

    /**
     * @param  array<string, mixed>  $data
     */
    public static function from(array $data): self
    {
        return new self(
            Data::string($data, 'id') ?? throw UnexpectedResponse::missing('media ID', $data),
            Data::string($data, 'url') ?? throw UnexpectedResponse::missing('media URL', $data),
            Data::string($data, 'mime_type'),
            Data::string($data, 'sha256'),
            Data::int($data, 'file_size'),
        );
    }
}
