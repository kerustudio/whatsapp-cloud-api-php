<?php

declare(strict_types=1);

namespace KeruStudio\WhatsAppCloudApi\Resources;

use KeruStudio\WhatsAppCloudApi\Contracts\Resources\BusinessUsernamesContract;
use KeruStudio\WhatsAppCloudApi\Contracts\TransporterContract;
use KeruStudio\WhatsAppCloudApi\Exceptions\InvalidRequest;
use KeruStudio\WhatsAppCloudApi\Responses\Username\BusinessUsername;
use KeruStudio\WhatsAppCloudApi\Support\Data;
use KeruStudio\WhatsAppCloudApi\Transporters\Payload;

/**
 * The username of the business phone number. Adopting one doesn't hide the phone number.
 * Each number can change it twice in a rolling 14 days, or 10 times for reserved usernames.
 *
 * @see https://developers.facebook.com/documentation/business-messaging/whatsapp/business-scoped-user-ids#business-usernames
 */
final readonly class BusinessUsernames implements BusinessUsernamesContract
{
    /**
     * Endings Meta names as not allowed. Its list is given as examples, so Meta may refuse
     * other domain endings too.
     */
    private const FORBIDDEN_ENDINGS = ['.com', '.org', '.net', '.int', '.edu', '.gov', '.mil', '.arpa', '.html', '.htm', '.txt', '.xml'];

    public function __construct(
        private TransporterContract $transporter,
        private string $phoneNumberId,
    ) {}

    public function current(): BusinessUsername
    {
        return BusinessUsername::from($this->transporter->request(Payload::get($this->path())));
    }

    /**
     * Adopts or changes the username. With $transfer, a username in use on another phone
     * number of the same business portfolio moves to this one.
     *
     * @throws InvalidRequest when the username breaks Meta's format rules
     */
    public function request(string $username, bool $transfer = false): BusinessUsername
    {
        $this->assertFormat($username);

        $data = $this->transporter->request(Payload::post($this->path(), [
            'username' => $username,
            'transfer_action' => $transfer ? 'force_transfer' : 'none',
        ]));

        return BusinessUsername::from($data, $username);
    }

    /**
     * Usernames WhatsApp reserved for the business portfolio, which are likelier to be approved.
     *
     * @return list<string>
     */
    public function suggestions(): array
    {
        $data = $this->transporter->request(Payload::get($this->phoneNumberId.'/username_suggestions'));
        $suggestions = [];

        foreach (Data::objects($data, 'data') as $row) {
            $usernames = $row['username_suggestions'] ?? [];

            if (is_array($usernames)) {
                array_push($suggestions, ...array_values(array_filter($usernames, is_string(...))));
            }
        }

        return $suggestions;
    }

    /**
     * Deleting doesn't reset the change limit.
     */
    public function delete(): bool
    {
        return Data::bool($this->transporter->request(Payload::delete($this->path())), 'success');
    }

    /**
     * Meta's rules: 3 to 35 of a-z, 0-9, period and underscore, with at least one letter. No
     * period may come first, last or twice in a row. It may not start with `www.` or end with
     * a domain.
     */
    private function assertFormat(string $username): void
    {
        $lower = strtolower($username);

        $reason = match (true) {
            preg_match('/^[a-z0-9._]{3,35}$/', $lower) !== 1 => 'must be 3 to 35 English letters, digits, periods or underscores',
            preg_match('/[a-z]/', $lower) !== 1 => 'needs at least one letter',
            str_starts_with($lower, '.') || str_ends_with($lower, '.') || str_contains($lower, '..') => 'cannot start or end with a period or have two in a row',
            str_starts_with($lower, 'www.') => 'cannot start with www.',
            $this->endsWithDomain($lower) => 'cannot end with a domain such as .com',
            default => null,
        };

        if ($reason !== null) {
            throw InvalidRequest::invalid("username [{$username}]", $reason);
        }
    }

    private function endsWithDomain(string $username): bool
    {
        foreach (self::FORBIDDEN_ENDINGS as $ending) {
            if (str_ends_with($username, $ending)) {
                return true;
            }
        }

        return false;
    }

    private function path(): string
    {
        return $this->phoneNumberId.'/username';
    }
}
