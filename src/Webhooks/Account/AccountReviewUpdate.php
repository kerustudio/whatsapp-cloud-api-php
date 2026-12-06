<?php

declare(strict_types=1);

namespace KeruStudio\WhatsAppCloudApi\Webhooks\Account;

use DateTimeImmutable;
use KeruStudio\WhatsAppCloudApi\Support\Data;
use KeruStudio\WhatsAppCloudApi\Webhooks\ChangeValue;
use KeruStudio\WhatsAppCloudApi\Webhooks\Concerns\DedupesByContent;
use KeruStudio\WhatsAppCloudApi\Webhooks\Update;

/**
 * The outcome of the account's policy review: `APPROVED`, `REJECTED`, `PENDING` or `DEFERRED`.
 * Only an approved account can use the APIs.
 *
 * @see https://developers.facebook.com/documentation/business-messaging/whatsapp/webhooks/reference/account_review_update
 */
final readonly class AccountReviewUpdate implements ChangeValue, Update
{
    use DedupesByContent;

    public const FIELD = 'account_review_update';

    public const APPROVED = 'APPROVED';

    public function __construct(
        public ?string $decision,
        public ?DateTimeImmutable $at = null,
    ) {}

    public static function from(array $value, ?DateTimeImmutable $at = null): self
    {
        return new self(Data::string($value, 'decision'), $at);
    }

    public function isApproved(): bool
    {
        return $this->decision === self::APPROVED;
    }
}
