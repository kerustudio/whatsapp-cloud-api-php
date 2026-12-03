<?php

declare(strict_types=1);

namespace KeruStudio\WhatsAppCloudApi\Identity;

use KeruStudio\WhatsAppCloudApi\Exceptions\InvalidIdentifier;
use Stringable;

/**
 * A business-scoped user ID: how WhatsApp identifies a user to your business portfolio,
 * whether or not their phone number is shared. A two-letter country code, a period,
 * and up to 128 letters and digits, such as `US.13491208655302741918`.
 *
 * Parent BSUIDs put `ENT.` after the country code, such as `US.ENT.11815799212886844830`,
 * and identify the same user across linked business portfolios.
 *
 * @see https://developers.facebook.com/documentation/business-messaging/whatsapp/business-scoped-user-ids
 */
final readonly class Bsuid implements Stringable
{
    private const PATTERN = '/^[A-Z]{2}\.(?:ENT\.)?[A-Za-z0-9]{1,128}$/';

    private function __construct(public string $value) {}

    public static function from(string $value): self
    {
        if (! self::isValid($value)) {
            throw InvalidIdentifier::bsuid($value);
        }

        return new self($value);
    }

    /**
     * A BSUID, or null for null and anything that isn't one.
     */
    public static function tryFrom(?string $value): ?self
    {
        return $value !== null && self::isValid($value) ? new self($value) : null;
    }

    public static function isValid(string $value): bool
    {
        return preg_match(self::PATTERN, $value) === 1;
    }

    public function countryCode(): string
    {
        return substr($this->value, 0, 2);
    }

    public function isParent(): bool
    {
        return str_starts_with(substr($this->value, 3), 'ENT.');
    }

    public function equals(self $other): bool
    {
        return $this->value === $other->value;
    }

    public function __toString(): string
    {
        return $this->value;
    }
}
