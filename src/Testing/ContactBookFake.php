<?php

declare(strict_types=1);

namespace KeruStudio\WhatsAppCloudApi\Testing;

use KeruStudio\WhatsAppCloudApi\Contracts\Resources\ContactBookContract;
use KeruStudio\WhatsAppCloudApi\Exceptions\InvalidIdentifier;
use KeruStudio\WhatsAppCloudApi\Identity\Bsuid;

/**
 * A contact book in memory. Its entries come from {@see add()}, as Meta adds them after a user
 * messages you from their phone number.
 */
final class ContactBookFake implements ContactBookContract
{
    /** @var array<string, true> */
    private array $entries = [];

    public function has(Bsuid|string $userId): bool
    {
        return isset($this->entries[$this->key($userId)]);
    }

    public function delete(Bsuid|string $userId): bool
    {
        $key = $this->key($userId);
        $existed = isset($this->entries[$key]);
        unset($this->entries[$key]);

        return $existed;
    }

    public function add(Bsuid|string $userId): void
    {
        $this->entries[$this->key($userId)] = true;
    }

    private function key(Bsuid|string $userId): string
    {
        $userId = is_string($userId) ? Bsuid::from($userId) : $userId;

        if ($userId->isParent()) {
            throw InvalidIdentifier::parentBsuidNotSupported($userId->value, 'The contact book');
        }

        return $userId->value;
    }
}
