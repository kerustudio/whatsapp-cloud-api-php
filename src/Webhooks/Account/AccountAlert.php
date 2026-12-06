<?php

declare(strict_types=1);

namespace KeruStudio\WhatsAppCloudApi\Webhooks\Account;

use DateTimeImmutable;
use KeruStudio\WhatsAppCloudApi\Support\Data;
use KeruStudio\WhatsAppCloudApi\Webhooks\ChangeValue;
use KeruStudio\WhatsAppCloudApi\Webhooks\Concerns\DedupesByContent;
use KeruStudio\WhatsAppCloudApi\Webhooks\Update;

/**
 * An alert about a business portfolio or phone number: a messaging limit increase denied or
 * deferred, an Official Business Account decision, or a lost profile photo. Severity is
 * `CRITICAL`, `WARNING` or `INFORMATIONAL`, and the entity type `BUSINESS`, `PHONE_NUMBER` or
 * `CURRENT_STATUS_ID`.
 *
 * @see https://developers.facebook.com/documentation/business-messaging/whatsapp/webhooks/reference/account_alerts
 */
final readonly class AccountAlert implements ChangeValue, Update
{
    use DedupesByContent;

    public const FIELD = 'account_alerts';

    public const CRITICAL = 'CRITICAL';

    public function __construct(
        public ?string $type,
        public ?string $severity,
        public ?string $status,
        public ?string $description,
        public ?string $entityType,
        public ?string $entityId,
        public ?DateTimeImmutable $at = null,
    ) {}

    public static function from(array $value, ?DateTimeImmutable $at = null): self
    {
        $alert = Data::object($value, 'alert_info');

        return new self(
            Data::string($alert, 'alert_type'),
            Data::string($alert, 'alert_severity'),
            Data::string($alert, 'alert_status'),
            Data::string($alert, 'alert_description'),
            Data::string($value, 'entity_type'),
            Data::id($value, 'entity_id'),
            $at,
        );
    }

    public function isCritical(): bool
    {
        return $this->severity === self::CRITICAL;
    }
}
