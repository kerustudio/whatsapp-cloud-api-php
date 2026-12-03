<?php

declare(strict_types=1);

namespace KeruStudio\WhatsAppCloudApi\Testing;

use KeruStudio\WhatsAppCloudApi\Contracts\Resources\BusinessUsernamesContract;
use KeruStudio\WhatsAppCloudApi\Responses\Username\BusinessUsername;
use KeruStudio\WhatsAppCloudApi\Responses\Username\UsernameStatus;

/**
 * Holds one username in memory. Requested usernames are approved at once, and taken
 * usernames or Meta's format rules are not checked: use the real client's tests for those.
 */
final class BusinessUsernamesFake implements BusinessUsernamesContract
{
    private ?string $username = null;

    /**
     * @param  list<string>  $suggestions
     */
    public function __construct(private readonly array $suggestions = []) {}

    public function current(): BusinessUsername
    {
        return new BusinessUsername($this->username, $this->username === null ? null : UsernameStatus::Approved->value);
    }

    public function request(string $username, bool $transfer = false): BusinessUsername
    {
        $this->username = $username;

        return $this->current();
    }

    /**
     * @return list<string>
     */
    public function suggestions(): array
    {
        return $this->suggestions;
    }

    public function delete(): bool
    {
        $had = $this->username !== null;
        $this->username = null;

        return $had;
    }
}
