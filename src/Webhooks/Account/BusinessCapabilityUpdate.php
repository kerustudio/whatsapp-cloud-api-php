<?php

declare(strict_types=1);

namespace KeruStudio\WhatsAppCloudApi\Webhooks\Account;

use DateTimeImmutable;
use KeruStudio\WhatsAppCloudApi\Support\Data;
use KeruStudio\WhatsAppCloudApi\Webhooks\ChangeValue;
use KeruStudio\WhatsAppCloudApi\Webhooks\Concerns\DedupesByContent;
use KeruStudio\WhatsAppCloudApi\Webhooks\Update;

/**
 * The business portfolio's limits changed, or a business account was created. The messaging
 * limit is a tier such as `TIER_10K`, though Meta's sample sends a number such as `2000`,
 * which is read as a string. Portfolios at the 250 limit report the phone number limit per portfolio,
 * and the others per business account.
 *
 * @see https://developers.facebook.com/documentation/business-messaging/whatsapp/webhooks/reference/business_capability_update
 */
final readonly class BusinessCapabilityUpdate implements ChangeValue, Update
{
    use DedupesByContent;

    public const FIELD = 'business_capability_update';

    public function __construct(
        public ?string $messagingLimit,
        public ?int $maxPhoneNumbersPerBusiness,
        public ?int $maxPhoneNumbersPerAccount,
        public ?DateTimeImmutable $at = null,
    ) {}

    public static function from(array $value, ?DateTimeImmutable $at = null): self
    {
        $limit = $value['max_daily_conversations_per_business'] ?? null;

        return new self(
            match (true) {
                is_string($limit) => $limit,
                is_int($limit) => (string) $limit,
                default => null,
            },
            Data::int($value, 'max_phone_numbers_per_business'),
            Data::int($value, 'max_phone_numbers_per_waba'),
            $at,
        );
    }
}
