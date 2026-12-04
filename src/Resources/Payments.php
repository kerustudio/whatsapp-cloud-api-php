<?php

declare(strict_types=1);

namespace KeruStudio\WhatsAppCloudApi\Resources;

use KeruStudio\WhatsAppCloudApi\Contracts\Resources\PaymentsContract;
use KeruStudio\WhatsAppCloudApi\Contracts\TransporterContract;
use KeruStudio\WhatsAppCloudApi\Exceptions\UnexpectedResponse;
use KeruStudio\WhatsAppCloudApi\Payments\Amount;
use KeruStudio\WhatsAppCloudApi\Payments\PaymentRegion;
use KeruStudio\WhatsAppCloudApi\Payments\RefundSpeed;
use KeruStudio\WhatsAppCloudApi\Responses\Payments\PaymentInfo;
use KeruStudio\WhatsAppCloudApi\Responses\Payments\RefundInfo;
use KeruStudio\WhatsAppCloudApi\Support\Data;
use KeruStudio\WhatsAppCloudApi\Support\Guard;
use KeruStudio\WhatsAppCloudApi\Transporters\Payload;

/**
 * Payments of orders sent through a payment gateway in India, found by the payment
 * configuration and reference ID of their order details.
 *
 * @see https://developers.facebook.com/documentation/business-messaging/whatsapp/payments/payments-in/pg#step-3
 */
final readonly class Payments implements PaymentsContract
{
    public function __construct(
        private TransporterContract $transporter,
        private string $phoneNumberId,
    ) {}

    /**
     * The payment's status and attempts. Look it up after a payment webhook, before
     * fulfilling the order.
     *
     * @throws UnexpectedResponse when Meta's answer holds no payment
     */
    public function retrieve(string $configuration, string $referenceId): PaymentInfo
    {
        $path = implode('/', [
            $this->phoneNumberId,
            'payments',
            rawurlencode(Guard::filled($configuration, 'payment configuration')),
            rawurlencode(Guard::filled($referenceId, 'reference ID')),
        ]);
        $data = $this->transporter->request(Payload::get($path));
        $payment = Data::objects($data, 'payments')[0] ?? throw UnexpectedResponse::missing('payment', $data);

        return PaymentInfo::from($payment);
    }

    /**
     * Refunds some or all of the payment.
     */
    public function refund(string $configuration, string $referenceId, Amount $amount, ?RefundSpeed $speed = null): RefundInfo
    {
        $body = ['reference_id' => Guard::filled($referenceId, 'reference ID')];

        if ($speed instanceof RefundSpeed) {
            $body['speed'] = $speed->value;
        }

        $body['payment_config_id'] = Guard::filled($configuration, 'payment configuration');
        $body['amount'] = [
            'currency' => PaymentRegion::India->currency(),
            'value' => (string) $amount->value,
            'offset' => (string) Amount::OFFSET,
        ];

        return RefundInfo::from($this->transporter->request(Payload::post($this->phoneNumberId.'/payments_refund', $body)));
    }
}
