<?php

declare(strict_types=1);

namespace KeruStudio\WhatsAppCloudApi\Webhooks\Account;

use DateTimeImmutable;
use KeruStudio\WhatsAppCloudApi\Support\Data;

/**
 * A restriction Meta placed on the account for policy violations, such as
 * `RESTRICTED_BIZ_INITIATED_MESSAGING`, with remediation steps when Meta has some.
 */
final readonly class AccountRestriction
{
    public function __construct(
        public ?string $type,
        public ?DateTimeImmutable $expiresAt,
        public ?string $remediation,
    ) {}

    /**
     * @param  array<string, mixed>  $data
     */
    public static function from(array $data): self
    {
        return new self(Data::string($data, 'restriction_type'), Data::time($data, 'expiration'), Data::string($data, 'remediation'));
    }
}
