<?php

declare(strict_types=1);

namespace KeruStudio\WhatsAppCloudApi\Payments\Methods;

use KeruStudio\WhatsAppCloudApi\Messages\Support\Assert;
use KeruStudio\WhatsAppCloudApi\Payments\PaymentRegion;

/**
 * A checkout link from the payment gateway, opened in the browser. In India the link's
 * domain must be enabled by Meta.
 *
 * @see https://developers.facebook.com/documentation/business-messaging/whatsapp/payments/payments-in/payment-links
 * @see https://developers.facebook.com/documentation/business-messaging/whatsapp/payments/payments-br/payment-links
 */
final readonly class PaymentLink implements PaymentMethod
{
    public function __construct(public string $uri)
    {
        Assert::url($uri, 'payment link');
    }

    public function supports(PaymentRegion $region): bool
    {
        return true;
    }

    public function parameters(PaymentRegion $region): array
    {
        $settings = ['payment_settings' => [['type' => 'payment_link', 'payment_link' => ['uri' => $this->uri]]]];

        return $region === PaymentRegion::India ? ['payment_type' => 'upi', ...$settings] : $settings;
    }
}
