<?php

declare(strict_types=1);

namespace KeruStudio\WhatsAppCloudApi\Webhooks\Ads;

use DateTimeImmutable;
use KeruStudio\WhatsAppCloudApi\Webhooks\Update;

/**
 * A lead or purchase Meta detected in a chat that started from a Click to WhatsApp ad, for
 * businesses that opted in to automatic events. The ID is the message's. Purchases carry
 * their value in thousandths of the currency, so `25000` USD is $25. Ads in WhatsApp Status
 * have no ad click ID.
 *
 * @see https://developers.facebook.com/documentation/business-messaging/whatsapp/webhooks/reference/automatic_events
 */
final readonly class AutomaticEvent implements Update
{
    public const LEAD = 'LeadSubmitted';

    public const PURCHASE = 'Purchase';

    public function __construct(
        public string $id,
        public ?string $name,
        public ?string $adClickId,
        public ?string $currency,
        public ?int $value,
        public ?DateTimeImmutable $at,
    ) {}

    public function isLead(): bool
    {
        return $this->name === self::LEAD;
    }

    public function isPurchase(): bool
    {
        return $this->name === self::PURCHASE;
    }

    public function dedupeKey(): string
    {
        return "automatic_event:{$this->id}:{$this->name}";
    }
}
