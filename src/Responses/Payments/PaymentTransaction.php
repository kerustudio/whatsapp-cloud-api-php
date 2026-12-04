<?php

declare(strict_types=1);

namespace KeruStudio\WhatsAppCloudApi\Responses\Payments;

use DateTimeImmutable;
use KeruStudio\WhatsAppCloudApi\Support\Data;

/**
 * One attempt to pay through the gateway. At most one attempt per payment succeeds.
 */
final readonly class PaymentTransaction
{
    public const SUCCESS = 'success';

    public const FAILED = 'failed';

    /**
     * @param  list<PaymentRefund>  $refunds
     */
    public function __construct(
        public ?string $id,
        public ?string $gatewayPaymentId,
        public ?string $gateway,
        public ?string $status,
        public ?string $method,
        public ?string $errorCode,
        public ?string $errorReason,
        public ?DateTimeImmutable $createdAt,
        public ?DateTimeImmutable $updatedAt,
        public array $refunds,
    ) {}

    /**
     * @param  array<string, mixed>  $data
     */
    public static function from(array $data): self
    {
        $error = Data::object($data, 'error');

        return new self(
            Data::string($data, 'id'),
            Data::string($data, 'pg_transaction_id'),
            Data::string($data, 'type'),
            Data::string($data, 'status'),
            Data::string(Data::object($data, 'method'), 'type'),
            Data::string($error, 'code'),
            Data::string($error, 'reason'),
            Data::time($data, 'created_timestamp'),
            Data::time($data, 'updated_timestamp'),
            array_map(PaymentRefund::from(...), Data::objects($data, 'refunds')),
        );
    }

    public function isSuccessful(): bool
    {
        return $this->status === self::SUCCESS;
    }

    public function isFailed(): bool
    {
        return $this->status === self::FAILED;
    }
}
