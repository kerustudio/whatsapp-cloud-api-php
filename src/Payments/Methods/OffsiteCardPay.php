<?php

declare(strict_types=1);

namespace KeruStudio\WhatsAppCloudApi\Payments\Methods;

use KeruStudio\WhatsAppCloudApi\Exceptions\InvalidMessage;
use KeruStudio\WhatsAppCloudApi\Messages\Support\Assert;

/**
 * One-click payment with a card the business holds, in Brazil. The user confirms the last
 * four digits; the credential ID comes back in the confirmation webhook.
 *
 * @see https://developers.facebook.com/documentation/business-messaging/whatsapp/payments/payments-br/one-click-payments
 */
final readonly class OffsiteCardPay implements PaymentMethod
{
    use BrazilPaymentSetting;

    public function __construct(
        public string $lastFourDigits,
        public string $credentialId,
    ) {
        if (preg_match('/^\d{4}$/', $lastFourDigits) !== 1) {
            throw InvalidMessage::invalid('card last four digits', "[{$lastFourDigits}] is not four digits");
        }

        Assert::filled($credentialId, 'card credential ID');
    }

    protected function settingType(): string
    {
        return 'offsite_card_pay';
    }

    protected function setting(): array
    {
        return ['last_four_digits' => $this->lastFourDigits, 'credential_id' => $this->credentialId];
    }
}
