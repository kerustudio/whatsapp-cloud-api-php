<?php

declare(strict_types=1);

namespace KeruStudio\WhatsAppCloudApi\Messages;

use KeruStudio\WhatsAppCloudApi\Exceptions\InvalidMessage;
use KeruStudio\WhatsAppCloudApi\Messages\Contacts\Contact;
use KeruStudio\WhatsAppCloudApi\Messages\Support\Assert;

/**
 * One or more contact cards. Meta allows 257 per message but advises sending few.
 *
 * @see https://developers.facebook.com/documentation/business-messaging/whatsapp/messages/contacts-messages
 */
final class Contacts extends Message
{
    public const MAX_CONTACTS = 257;

    /** @var list<Contact> */
    private array $contacts = [];

    public function contact(Contact ...$contacts): self
    {
        $all = [...$this->contacts, ...array_values($contacts)];

        Assert::count($all, 1, self::MAX_CONTACTS, 'contacts');

        $message = clone $this;
        $message->contacts = $all;

        return $message;
    }

    public function type(): string
    {
        return 'contacts';
    }

    protected function content(): array
    {
        if ($this->contacts === []) {
            throw InvalidMessage::missing('contact', $this);
        }

        return array_map(static fn (Contact $contact): array => $contact->toArray(), $this->contacts);
    }
}
