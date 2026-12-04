<?php

declare(strict_types=1);

namespace KeruStudio\WhatsAppCloudApi\Testing;

use KeruStudio\WhatsAppCloudApi\Contracts\Resources\PaymentsContract;
use KeruStudio\WhatsAppCloudApi\Payments\Amount;
use KeruStudio\WhatsAppCloudApi\Payments\PaymentRegion;
use KeruStudio\WhatsAppCloudApi\Payments\PaymentStatus;
use KeruStudio\WhatsAppCloudApi\Payments\RefundSpeed;
use KeruStudio\WhatsAppCloudApi\Responses\Payments\PaymentInfo;
use KeruStudio\WhatsAppCloudApi\Responses\Payments\RefundInfo;

/**
 * Holds the payments a test sets and records refunds. Unknown payments are pending, with
 * no attempts yet.
 */
final class PaymentsFake implements PaymentsContract
{
    /** @var array<string, PaymentInfo> */
    private array $payments = [];

    /** @var list<array{configuration: string, referenceId: string, amount: Amount, speed: ?RefundSpeed}> */
    private array $refunds = [];

    public function setPayment(string $configuration, PaymentInfo $payment): void
    {
        $this->payments[$configuration.'/'.$payment->referenceId] = $payment;
    }

    public function retrieve(string $configuration, string $referenceId): PaymentInfo
    {
        return $this->payments[$configuration.'/'.$referenceId]
            ?? new PaymentInfo($referenceId, PaymentStatus::Pending->value, PaymentRegion::India->currency(), null, [], [], [], []);
    }

    public function refund(string $configuration, string $referenceId, Amount $amount, ?RefundSpeed $speed = null): RefundInfo
    {
        $this->refunds[] = ['configuration' => $configuration, 'referenceId' => $referenceId, 'amount' => $amount, 'speed' => $speed];

        return new RefundInfo('refund-'.count($this->refunds), RefundInfo::PENDING, ($speed ?? RefundSpeed::Normal)->value);
    }

    /**
     * @return list<array{configuration: string, referenceId: string, amount: Amount, speed: ?RefundSpeed}>
     */
    public function refunds(): array
    {
        return $this->refunds;
    }
}
