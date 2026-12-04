<?php

declare(strict_types=1);

namespace KeruStudio\WhatsAppCloudApi\Payments;

/**
 * The payment method of a payment request button, in Brazil. Each has a fixed label.
 */
enum PaymentRequestType: string
{
    case Pix = 'pix_dynamic_code';
    case Boleto = 'boleto';
    case PaymentLink = 'payment_link';
    case Card = 'offsite_card_pay';

    public function label(): string
    {
        return match ($this) {
            self::Pix => 'Copy Pix code',
            self::Boleto => 'Copy Boleto code',
            self::PaymentLink => 'Open payment link',
            self::Card => 'Review payment',
        };
    }

    /**
     * The field holding the method's code, line or link; cards have none.
     */
    public function valueField(): ?string
    {
        return match ($this) {
            self::Pix => 'code',
            self::Boleto => 'digitable_line',
            self::PaymentLink => 'uri',
            self::Card => null,
        };
    }
}
