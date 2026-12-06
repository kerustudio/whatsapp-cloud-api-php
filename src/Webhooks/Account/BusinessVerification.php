<?php

declare(strict_types=1);

namespace KeruStudio\WhatsAppCloudApi\Webhooks\Account;

use KeruStudio\WhatsAppCloudApi\Support\Data;

/**
 * A partner-led business verification submission: `APPROVED`, `DISCARDED`, `FAILED`,
 * `PENDING` or `REVOKED`, with the reasons a failed one was rejected.
 */
final readonly class BusinessVerification
{
    public const APPROVED = 'APPROVED';

    private const NO_REASON = 'NONE';

    /**
     * @param  list<string>  $rejectionReasons
     */
    public function __construct(
        public ?string $clientBusinessId,
        public ?string $status,
        public array $rejectionReasons,
    ) {}

    /**
     * @param  array<string, mixed>  $data
     */
    public static function from(array $data): self
    {
        return new self(
            Data::id($data, 'client_business_id'),
            Data::string($data, 'status'),
            array_values(array_diff(Data::strings($data, 'rejection_reasons'), [self::NO_REASON])),
        );
    }

    public function isApproved(): bool
    {
        return $this->status === self::APPROVED;
    }
}
