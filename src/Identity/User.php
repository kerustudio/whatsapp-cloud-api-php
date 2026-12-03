<?php

declare(strict_types=1);

namespace KeruStudio\WhatsAppCloudApi\Identity;

use KeruStudio\WhatsAppCloudApi\Exceptions\InvalidIdentifier;

/**
 * A WhatsApp user as far as your business can see them. Users who adopt a username may hide
 * their phone number, so the BSUID is the identifier to rely on and the phone is optional.
 */
final readonly class User
{
    public ?string $phone;

    public function __construct(
        ?string $phone = null,
        public ?Bsuid $userId = null,
        public ?Bsuid $parentUserId = null,
        public ?string $username = null,
        public ?string $name = null,
    ) {
        if ($phone === null && ! $userId instanceof Bsuid && ! $parentUserId instanceof Bsuid) {
            throw InvalidIdentifier::userWithoutIdentifier();
        }

        $this->phone = $phone === null ? null : PhoneNumber::normalise($phone);
    }

    public static function withPhone(string $phone): self
    {
        return new self(phone: $phone);
    }

    public static function withBsuid(Bsuid|string $userId): self
    {
        return new self(userId: is_string($userId) ? Bsuid::from($userId) : $userId);
    }

    /**
     * Whether both are the same person: by BSUID when both have one, otherwise by phone.
     */
    public function is(self $other): bool
    {
        if ($this->userId instanceof Bsuid && $other->userId instanceof Bsuid) {
            return $this->userId->equals($other->userId);
        }

        if ($this->parentUserId instanceof Bsuid && $other->parentUserId instanceof Bsuid) {
            return $this->parentUserId->equals($other->parentUserId);
        }

        return $this->phone !== null && $this->phone === $other->phone;
    }
}
