<?php

declare(strict_types=1);

namespace KeruStudio\WhatsAppCloudApi\Responses\Payments;

use DateTimeImmutable;
use KeruStudio\WhatsAppCloudApi\Payments\Amount;
use KeruStudio\WhatsAppCloudApi\Support\Data;

/**
 * A refund of a payment. The gateway picks the speed, which may differ from the one asked.
 */
final readonly class PaymentRefund
{
    public const SUCCESS = 'success';

    public function __construct(
        public ?string $id,
        public ?Amount $amount,
        public ?string $speed,
        public ?string $status,
        public ?DateTimeImmutable $createdAt,
        public ?DateTimeImmutable $updatedAt,
    ) {}

    /**
     * @param  array<string, mixed>  $data
     */
    public static function from(array $data): self
    {
        return new self(
            Data::string($data, 'id'),
            Amount::from(Data::object($data, 'amount')),
            Data::string($data, 'speed_processed'),
            Data::string($data, 'status'),
            Data::time($data, 'created_timestamp'),
            Data::time($data, 'updated_timestamp'),
        );
    }

    public function isSuccessful(): bool
    {
        return $this->status === self::SUCCESS;
    }
}
