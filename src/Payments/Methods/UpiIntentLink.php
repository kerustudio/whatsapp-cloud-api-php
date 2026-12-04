<?php

declare(strict_types=1);

namespace KeruStudio\WhatsAppCloudApi\Payments\Methods;

use KeruStudio\WhatsAppCloudApi\Exceptions\InvalidMessage;
use KeruStudio\WhatsAppCloudApi\Payments\PaymentRegion;

/**
 * Payment by UPI app to the UPI intent your payment gateway created for the order, such as
 * `upi://pay?pa=abc@psp&pn=ABC&tr=877376394`, in India. Meta recommends this over
 * {@see UpiIntent}. Only the `pa`, `pn`, `mc`, `purpose` and `tr` attributes are supported.
 *
 * @see https://developers.facebook.com/documentation/business-messaging/whatsapp/payments/payments-in/upi-intent/dynamic-vpa
 */
final readonly class UpiIntentLink implements PaymentMethod
{
    public function __construct(public string $link)
    {
        if (! str_starts_with($link, 'upi://pay?')) {
            throw InvalidMessage::invalid('UPI intent link', "[{$link}] is not a upi://pay link");
        }
    }

    public function supports(PaymentRegion $region): bool
    {
        return $region === PaymentRegion::India;
    }

    public function parameters(PaymentRegion $region): array
    {
        return ['payment_settings' => [['type' => 'upi_intent_link', 'upi_intent_link' => ['link' => $this->link]]]];
    }
}
