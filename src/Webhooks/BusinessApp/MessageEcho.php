<?php

declare(strict_types=1);

namespace KeruStudio\WhatsAppCloudApi\Webhooks\BusinessApp;

use KeruStudio\WhatsAppCloudApi\Identity\User;
use KeruStudio\WhatsAppCloudApi\Webhooks\Messages\IncomingMessage;
use KeruStudio\WhatsAppCloudApi\Webhooks\Update;

/**
 * A message the business sent from the WhatsApp Business app or a linked device. Its content
 * is read like a user's message, without a sender.
 *
 * @see https://developers.facebook.com/documentation/business-messaging/whatsapp/webhooks/reference/smb_message_echoes
 */
final readonly class MessageEcho implements Update
{
    public function __construct(
        public IncomingMessage $message,
        public ?User $to,
    ) {}

    public function dedupeKey(): string
    {
        return "echo:{$this->message->id}:{$this->message->type()}";
    }
}
