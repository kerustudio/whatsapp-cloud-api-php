<?php

declare(strict_types=1);

namespace KeruStudio\WhatsAppCloudApi\Webhooks;

use DateTimeImmutable;
use KeruStudio\WhatsAppCloudApi\Responses\Username\UsernameStatus;
use KeruStudio\WhatsAppCloudApi\Support\Data;
use KeruStudio\WhatsAppCloudApi\Webhooks\Concerns\DedupesByContent;

/**
 * The value of a `business_username_updates` change: the business username's status moved.
 */
final readonly class UsernameUpdate implements ChangeValue, Update
{
    use DedupesByContent;

    public const FIELD = 'business_username_updates';

    public function __construct(
        public ?string $displayPhoneNumber,
        public ?string $username,
        public ?string $value,
        public ?string $context,
        public ?DateTimeImmutable $at = null,
    ) {}

    /**
     * @param  array<string, mixed>  $value
     */
    public static function from(array $value, ?DateTimeImmutable $at = null): self
    {
        return new self(
            Data::string($value, 'display_phone_number'),
            Data::string($value, 'username'),
            Data::string($value, 'status'),
            Data::string($value, 'context'),
            $at,
        );
    }

    public function status(): ?UsernameStatus
    {
        return $this->value === null ? null : UsernameStatus::tryFrom($this->value);
    }

    /**
     * Whether Meta revoked the username: deleted it, or replaced it with a generated one.
     */
    public function isRevoked(): bool
    {
        return $this->context === 'revoked';
    }
}
