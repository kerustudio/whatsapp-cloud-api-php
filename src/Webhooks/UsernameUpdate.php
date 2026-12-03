<?php

declare(strict_types=1);

namespace KeruStudio\WhatsAppCloudApi\Webhooks;

use KeruStudio\WhatsAppCloudApi\Responses\Username\UsernameStatus;
use KeruStudio\WhatsAppCloudApi\Support\Data;

/**
 * The value of a `business_username_updates` change: the business username's status moved.
 */
final readonly class UsernameUpdate implements ChangeValue, Update
{
    public const FIELD = 'business_username_updates';

    public function __construct(
        public ?string $displayPhoneNumber,
        public ?string $username,
        public ?string $value,
        public ?string $context,
    ) {}

    /**
     * @param  array<string, mixed>  $value
     */
    public static function from(array $value): self
    {
        return new self(
            Data::string($value, 'display_phone_number'),
            Data::string($value, 'username'),
            Data::string($value, 'status'),
            Data::string($value, 'context'),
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
