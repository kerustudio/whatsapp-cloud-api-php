<?php

declare(strict_types=1);

namespace KeruStudio\WhatsAppCloudApi\Identity;

use KeruStudio\WhatsAppCloudApi\Exceptions\InvalidIdentifier;
use Stringable;

/**
 * A WhatsApp group created through the Groups API. Group IDs come from Meta and are always
 * wrapped explicitly, never guessed from a string.
 */
final readonly class Group implements Stringable
{
    private function __construct(public string $id) {}

    public static function id(string $id): self
    {
        if (trim($id) === '') {
            throw InvalidIdentifier::group($id);
        }

        return new self($id);
    }

    public function __toString(): string
    {
        return $this->id;
    }
}
