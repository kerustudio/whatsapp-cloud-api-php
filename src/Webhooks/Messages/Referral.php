<?php

declare(strict_types=1);

namespace KeruStudio\WhatsAppCloudApi\Webhooks\Messages;

use KeruStudio\WhatsAppCloudApi\Support\Data;

/**
 * The Click to WhatsApp ad a conversation started from.
 */
final readonly class Referral
{
    public function __construct(
        public ?string $sourceUrl,
        public ?string $sourceId,
        public ?string $sourceType,
        public ?string $body,
        public ?string $headline,
        public ?string $mediaType,
        public ?string $imageUrl,
        public ?string $videoUrl,
        public ?string $thumbnailUrl,
        public ?string $clickId,
        public ?string $welcomeMessage,
    ) {}

    /**
     * @param  array<string, mixed>  $data
     */
    public static function from(array $data): self
    {
        return new self(
            Data::string($data, 'source_url'),
            Data::string($data, 'source_id'),
            Data::string($data, 'source_type'),
            Data::string($data, 'body'),
            Data::string($data, 'headline'),
            Data::string($data, 'media_type'),
            Data::string($data, 'image_url'),
            Data::string($data, 'video_url'),
            Data::string($data, 'thumbnail_url'),
            Data::string($data, 'ctwa_clid'),
            Data::string(Data::object($data, 'welcome_message'), 'text'),
        );
    }
}
