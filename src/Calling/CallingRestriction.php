<?php

declare(strict_types=1);

namespace KeruStudio\WhatsAppCloudApi\Calling;

use DateTimeImmutable;
use KeruStudio\WhatsAppCloudApi\Support\Data;

/**
 * A temporary limit Meta placed on a number's calling, such as after many declined calls.
 */
final readonly class CallingRestriction
{
    public function __construct(
        public ?CallingRestrictionType $type,
        public ?string $reason,
        public ?DateTimeImmutable $expiresAt,
    ) {}

    /**
     * @param  array<string, mixed>  $data
     */
    public static function from(array $data): self
    {
        return new self(
            CallingRestrictionType::tryFrom(Data::string($data, 'type') ?? ''),
            Data::string($data, 'reason'),
            Data::time($data, 'expiration'),
        );
    }
}
