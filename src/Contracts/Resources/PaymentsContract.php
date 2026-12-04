<?php

declare(strict_types=1);

namespace KeruStudio\WhatsAppCloudApi\Contracts\Resources;

use KeruStudio\WhatsAppCloudApi\Payments\Amount;
use KeruStudio\WhatsAppCloudApi\Payments\RefundSpeed;
use KeruStudio\WhatsAppCloudApi\Responses\Payments\PaymentInfo;
use KeruStudio\WhatsAppCloudApi\Responses\Payments\RefundInfo;

interface PaymentsContract
{
    public function retrieve(string $configuration, string $referenceId): PaymentInfo;

    public function refund(string $configuration, string $referenceId, Amount $amount, ?RefundSpeed $speed = null): RefundInfo;
}
