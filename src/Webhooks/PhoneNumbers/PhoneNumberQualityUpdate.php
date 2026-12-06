<?php

declare(strict_types=1);

namespace KeruStudio\WhatsAppCloudApi\Webhooks\PhoneNumbers;

use DateTimeImmutable;
use KeruStudio\WhatsAppCloudApi\Support\Data;
use KeruStudio\WhatsAppCloudApi\Webhooks\ChangeValue;
use KeruStudio\WhatsAppCloudApi\Webhooks\Concerns\DedupesByContent;
use KeruStudio\WhatsAppCloudApi\Webhooks\Update;

/**
 * A phone number's messaging limit or throughput changed. {@see $maxDailyConversations} holds
 * the business portfolio's limit. Meta is removing `current_limit` and `old_limit`, which are
 * kept while they are sent.
 */
final readonly class PhoneNumberQualityUpdate implements ChangeValue, Update
{
    use DedupesByContent;

    public const FIELD = 'phone_number_quality_update';

    public function __construct(
        public ?string $displayPhoneNumber,
        public ?string $event,
        public ?string $maxDailyConversations,
        public ?string $currentLimit,
        public ?string $oldLimit,
        public ?DateTimeImmutable $at = null,
    ) {}

    public static function from(array $value, ?DateTimeImmutable $at = null): self
    {
        return new self(
            Data::string($value, 'display_phone_number'),
            Data::string($value, 'event'),
            Data::string($value, 'max_daily_conversations_per_business'),
            Data::string($value, 'current_limit'),
            Data::string($value, 'old_limit'),
            $at,
        );
    }
}
