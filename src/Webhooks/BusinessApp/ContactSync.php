<?php

declare(strict_types=1);

namespace KeruStudio\WhatsAppCloudApi\Webhooks\BusinessApp;

use DateTimeImmutable;
use KeruStudio\WhatsAppCloudApi\Identity\User;
use KeruStudio\WhatsAppCloudApi\Support\Fingerprint;
use KeruStudio\WhatsAppCloudApi\Webhooks\Update;

/**
 * A contact added, edited or removed in the business's WhatsApp Business app address book.
 * The user's name is their full name there. Removals carry no names.
 *
 * @see https://developers.facebook.com/documentation/business-messaging/whatsapp/webhooks/reference/smb_app_state_sync
 */
final readonly class ContactSync implements Update
{
    public const REMOVE = 'remove';

    public function __construct(
        public ?User $user,
        public ?string $firstName,
        public ?string $action,
        public ?DateTimeImmutable $at,
    ) {}

    public function isRemoval(): bool
    {
        return $this->action === self::REMOVE;
    }

    public function dedupeKey(): string
    {
        return 'contact_sync:'.Fingerprint::of($this);
    }
}
