<?php

declare(strict_types=1);

namespace KeruStudio\WhatsAppCloudApi\Payments\Methods;

use KeruStudio\WhatsAppCloudApi\Payments\PaymentRegion;

/**
 * How the user pays an order: the fields it adds to the order details parameters.
 */
interface PaymentMethod
{
    public function supports(PaymentRegion $region): bool;

    /**
     * @return array<string, mixed>
     */
    public function parameters(PaymentRegion $region): array;
}
