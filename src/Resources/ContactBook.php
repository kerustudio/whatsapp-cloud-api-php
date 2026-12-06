<?php

declare(strict_types=1);

namespace KeruStudio\WhatsAppCloudApi\Resources;

use KeruStudio\WhatsAppCloudApi\Contracts\Resources\ContactBookContract;
use KeruStudio\WhatsAppCloudApi\Contracts\TransporterContract;
use KeruStudio\WhatsAppCloudApi\Exceptions\InvalidIdentifier;
use KeruStudio\WhatsAppCloudApi\Identity\Bsuid;
use KeruStudio\WhatsAppCloudApi\Support\Data;
use KeruStudio\WhatsAppCloudApi\Transporters\Payload;

/**
 * Meta's contact book, which keeps the phone number of every user your business portfolio
 * talks to, so webhooks carry it even for users with a username. Entries are keyed by the
 * BSUID. Parent BSUIDs are not accepted.
 *
 * @see https://developers.facebook.com/documentation/business-messaging/whatsapp/business-scoped-user-ids#contact-book
 */
final readonly class ContactBook implements ContactBookContract
{
    public function __construct(
        private TransporterContract $transporter,
        private string $phoneNumberId,
    ) {}

    /**
     * Whether the contact book holds a phone number for the user. False also for a BSUID
     * that is unknown or out of date: BSUIDs change when users change their number.
     */
    public function has(Bsuid|string $userId): bool
    {
        $userId = $this->bsuid($userId);
        $data = $this->transporter->request(Payload::get($this->path(), $this->query($userId)));

        foreach (Data::objects($data, 'contacts') as $contact) {
            if (Data::string($contact, 'bsuid') === $userId->value) {
                return Data::bool($contact, 'present');
            }
        }

        return false;
    }

    /**
     * Removes the user's entry. Returns whether there was one to remove.
     */
    public function delete(Bsuid|string $userId): bool
    {
        return Data::bool($this->transporter->request(Payload::delete($this->path(), $this->query($this->bsuid($userId)))), 'deleted');
    }

    private function bsuid(Bsuid|string $userId): Bsuid
    {
        $userId = is_string($userId) ? Bsuid::from($userId) : $userId;

        if ($userId->isParent()) {
            throw InvalidIdentifier::parentBsuidNotSupported($userId->value, 'The contact book');
        }

        return $userId;
    }

    /**
     * @return array{messaging_product: string, bsuid: string}
     */
    private function query(Bsuid $userId): array
    {
        return ['messaging_product' => 'whatsapp', 'bsuid' => $userId->value];
    }

    private function path(): string
    {
        return $this->phoneNumberId.'/contact_book';
    }
}
