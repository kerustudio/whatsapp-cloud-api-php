<?php

declare(strict_types=1);

namespace KeruStudio\WhatsAppCloudApi\Payments\Methods;

use KeruStudio\WhatsAppCloudApi\Messages\Support\Assert;

/**
 * A boleto whose digitable line WhatsApp copies for the user, in Brazil.
 *
 * @see https://developers.facebook.com/documentation/business-messaging/whatsapp/payments/payments-br/boleto
 */
final readonly class Boleto implements PaymentMethod
{
    use BrazilPaymentSetting;

    public function __construct(public string $digitableLine)
    {
        Assert::filled($digitableLine, 'boleto digitable line');
    }

    protected function settingType(): string
    {
        return 'boleto';
    }

    protected function setting(): array
    {
        return ['digitable_line' => $this->digitableLine];
    }
}
