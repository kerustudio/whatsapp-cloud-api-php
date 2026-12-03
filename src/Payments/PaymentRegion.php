<?php

declare(strict_types=1);

namespace KeruStudio\WhatsAppCloudApi\Payments;

/**
 * Where an order is paid. Each region has its own currency, payment methods and rules.
 */
enum PaymentRegion
{
    case India;
    case Brazil;

    public function currency(): string
    {
        return match ($this) {
            self::India => 'INR',
            self::Brazil => 'BRL',
        };
    }

    public function maxReferenceLength(): int
    {
        return match ($this) {
            self::India => 35,
            self::Brazil => 60,
        };
    }
}
