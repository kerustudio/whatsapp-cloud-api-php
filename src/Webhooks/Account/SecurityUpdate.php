<?php

declare(strict_types=1);

namespace KeruStudio\WhatsAppCloudApi\Webhooks\Account;

use DateTimeImmutable;
use KeruStudio\WhatsAppCloudApi\Support\Data;
use KeruStudio\WhatsAppCloudApi\Webhooks\ChangeValue;
use KeruStudio\WhatsAppCloudApi\Webhooks\Concerns\DedupesByContent;
use KeruStudio\WhatsAppCloudApi\Webhooks\Update;

/**
 * A business phone number's two-step verification changed. Reset requests name the Meta
 * Business Suite user who asked.
 *
 * @see https://developers.facebook.com/documentation/business-messaging/whatsapp/webhooks/reference/security
 */
final readonly class SecurityUpdate implements ChangeValue, Update
{
    use DedupesByContent;

    public const FIELD = 'security';

    public function __construct(
        public ?string $event,
        public ?string $displayPhoneNumber,
        public ?string $requester,
        public ?DateTimeImmutable $at = null,
    ) {}

    public static function from(array $value, ?DateTimeImmutable $at = null): self
    {
        return new self(Data::string($value, 'event'), Data::string($value, 'display_phone_number'), Data::id($value, 'requester'), $at);
    }

    public function type(): ?SecurityEvent
    {
        return SecurityEvent::tryFrom($this->event ?? '');
    }
}
