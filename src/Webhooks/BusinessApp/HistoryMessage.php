<?php

declare(strict_types=1);

namespace KeruStudio\WhatsAppCloudApi\Webhooks\BusinessApp;

use KeruStudio\WhatsAppCloudApi\Identity\User;
use KeruStudio\WhatsAppCloudApi\Webhooks\Messages\IncomingMessage;
use KeruStudio\WhatsAppCloudApi\Webhooks\Update;

/**
 * A message from a WhatsApp Business app chat's history, sent by the business or by the user.
 * Media messages arrive as placeholders. Those sent within 14 days of onboarding follow in a
 * separate webhook with their media. The status is Meta's last delivery status, such as
 * `READ`.
 *
 * @see https://developers.facebook.com/documentation/business-messaging/whatsapp/webhooks/reference/history
 */
final readonly class HistoryMessage implements Update
{
    public const MEDIA_PLACEHOLDER = 'media_placeholder';

    public function __construct(
        public IncomingMessage $message,
        public ?User $user,
        public bool $fromBusiness,
        public ?string $status,
    ) {}

    public function isMediaPlaceholder(): bool
    {
        return $this->message->type() === self::MEDIA_PLACEHOLDER;
    }

    public function dedupeKey(): string
    {
        return "history:{$this->message->id}:{$this->message->type()}";
    }
}
