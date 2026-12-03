<?php

declare(strict_types=1);

namespace KeruStudio\WhatsAppCloudApi\Webhooks\Groups;

use KeruStudio\WhatsAppCloudApi\Responses\ReportedError;
use KeruStudio\WhatsAppCloudApi\Support\Data;

/**
 * One requested change to a group's subject, description or picture, and whether it took.
 * Text is set for the subject and description, the media type and hash for the picture.
 */
final readonly class SettingChange
{
    /**
     * @param  list<ReportedError>  $errors
     */
    public function __construct(
        public bool $successful,
        public ?string $text,
        public ?string $mimeType,
        public ?string $sha256,
        public array $errors,
    ) {}

    /**
     * @param  array<string, mixed>  $data
     */
    public static function from(array $data): ?self
    {
        if ($data === []) {
            return null;
        }

        return new self(
            Data::bool($data, 'update_successful'),
            Data::string($data, 'text'),
            Data::string($data, 'mime_type'),
            Data::string($data, 'sha256'),
            ReportedError::listFrom($data),
        );
    }
}
