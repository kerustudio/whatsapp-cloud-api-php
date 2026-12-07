<?php

declare(strict_types=1);

namespace KeruStudio\WhatsAppCloudApi\Responses\BusinessAccounts;

use DateTimeImmutable;
use KeruStudio\WhatsAppCloudApi\Support\Data;

/**
 * A change made to the business account, such as `MESSAGE_TEMPLATE_ADDED` in the
 * `MESSAGE_TEMPLATE` category, with who made it. Categories and event types stay as sent.
 *
 * @see https://developers.facebook.com/documentation/business-messaging/whatsapp/reference/whatsapp-business-account/whatsapp-business-account-activities-api
 */
final readonly class Activity
{
    public const FIELDS = 'id,actor_business_id,actor_id,category,event_type,timestamp';

    public function __construct(
        public ?string $id,
        public ?string $category,
        public string $eventType,
        public ?DateTimeImmutable $occurredAt,
        public ?string $actorId = null,
        public ?string $actorBusinessId = null,
    ) {}

    /**
     * @param  array<string, mixed>  $data
     */
    public static function from(array $data): ?self
    {
        $eventType = Data::string($data, 'event_type');

        if ($eventType === null) {
            return null;
        }

        return new self(
            Data::id($data, 'id'),
            Data::string($data, 'category'),
            $eventType,
            Data::time($data, 'timestamp'),
            Data::id($data, 'actor_id'),
            Data::id($data, 'actor_business_id'),
        );
    }
}
