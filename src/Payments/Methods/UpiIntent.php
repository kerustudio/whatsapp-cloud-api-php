<?php

declare(strict_types=1);

namespace KeruStudio\WhatsAppCloudApi\Payments\Methods;

use KeruStudio\WhatsAppCloudApi\Messages\Support\Assert;
use KeruStudio\WhatsAppCloudApi\Payments\PaymentRegion;

/**
 * Payment by UPI app to the VPA of a payment configuration set up in WhatsApp Manager, in
 * India. Meta asks businesses to move to {@see UpiIntentLink}.
 *
 * @see https://developers.facebook.com/documentation/business-messaging/whatsapp/payments/payments-in/upi-intent
 */
final readonly class UpiIntent implements PaymentMethod
{
    public function __construct(
        public string $configuration,
        public ?UpiApp $preferredApp = null,
    ) {
        Assert::text($configuration, PaymentGateway::MAX_CONFIGURATION_LENGTH, 'payment configuration');
    }

    /**
     * Lists the UPI app first among the user's choices.
     */
    public function preferApp(UpiApp $app): self
    {
        return new self($this->configuration, $app);
    }

    public function supports(PaymentRegion $region): bool
    {
        return $region === PaymentRegion::India;
    }

    public function parameters(PaymentRegion $region): array
    {
        $parameters = ['payment_type' => 'upi', 'payment_configuration' => $this->configuration];

        if ($this->preferredApp instanceof UpiApp) {
            $parameters['preferred_payment_methods'] = [['method' => $this->preferredApp->value]];
        }

        return $parameters;
    }
}
