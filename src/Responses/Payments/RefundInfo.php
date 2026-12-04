<?php

declare(strict_types=1);

namespace KeruStudio\WhatsAppCloudApi\Responses\Payments;

use KeruStudio\WhatsAppCloudApi\Exceptions\UnexpectedResponse;
use KeruStudio\WhatsAppCloudApi\Support\Data;

/**
 * A refund Meta passed to the gateway. Follow its progress in payment webhooks.
 */
final readonly class RefundInfo
{
    public const PENDING = 'pending';

    public const FAILED = 'failed';

    public const COMPLETED = 'completed';

    public function __construct(
        public string $id,
        public ?string $status,
        public ?string $speed,
    ) {}

    /**
     * @param  array<string, mixed>  $data
     *
     * @throws UnexpectedResponse when Meta's answer has no refund ID
     */
    public static function from(array $data): self
    {
        return new self(
            Data::string($data, 'id') ?? throw UnexpectedResponse::missing('refund ID', $data),
            Data::string($data, 'status'),
            Data::string($data, 'speed_processed'),
        );
    }
}
