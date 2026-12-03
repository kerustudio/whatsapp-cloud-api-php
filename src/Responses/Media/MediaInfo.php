<?php

declare(strict_types=1);

namespace KeruStudio\WhatsAppCloudApi\Responses\Media;

use KeruStudio\WhatsAppCloudApi\Exceptions\UnexpectedResponse;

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
        $id = $data['id'] ?? null;
        $url = $data['url'] ?? null;
        $fileSize = $data['file_size'] ?? null;

        return new self(
            is_string($id) ? $id : throw UnexpectedResponse::missing('media ID', $data),
            is_string($url) ? $url : throw UnexpectedResponse::missing('media URL', $data),
            is_string($data['mime_type'] ?? null) ? $data['mime_type'] : null,
            is_string($data['sha256'] ?? null) ? $data['sha256'] : null,
            is_int($fileSize) || (is_string($fileSize) && ctype_digit($fileSize)) ? (int) $fileSize : null,
        );
    }
}
