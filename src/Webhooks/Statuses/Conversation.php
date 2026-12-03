<?php

declare(strict_types=1);

namespace KeruStudio\WhatsAppCloudApi\Webhooks\Statuses;

use DateTimeImmutable;
use KeruStudio\WhatsAppCloudApi\Support\Data;

/**
 * The conversation a message opened. From v24.0 Meta sends it only for free entry point
 * conversations.
 */
final readonly class Conversation
{
    public function __construct(
        public ?string $id,
        public ?string $category,
        public ?DateTimeImmutable $expiresAt,
    ) {}

    /**
     * @param  array<string, mixed>  $data
     */
    public static function from(array $data): self
    {
        return new self(
            Data::string($data, 'id'),
            Data::string(Data::object($data, 'origin'), 'type'),
            Data::time($data, 'expiration_timestamp'),
        );
    }
}
