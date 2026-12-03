<?php

declare(strict_types=1);

namespace KeruStudio\WhatsAppCloudApi\Responses\Username;

use KeruStudio\WhatsAppCloudApi\Support\Data;

/**
 * The username of a business phone number and its status. Meta may add statuses, so the
 * status is kept as sent and {@see status()} reads it.
 */
final readonly class BusinessUsername
{
    public function __construct(
        public ?string $username,
        public ?string $value,
    ) {}

    /**
     * @param  array<string, mixed>  $data
     */
    public static function from(array $data, ?string $username = null): self
    {
        return new self(Data::string($data, 'username') ?? $username, Data::string($data, 'status'));
    }

    public function status(): ?UsernameStatus
    {
        return $this->value === null ? null : UsernameStatus::tryFrom($this->value);
    }

    public function hasUsername(): bool
    {
        return $this->username !== null;
    }
}
