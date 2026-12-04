<?php

declare(strict_types=1);

namespace KeruStudio\WhatsAppCloudApi\Webhooks\Messages;

use DateTimeImmutable;

/**
 * The user confirmed paying an order with a card the business holds, in Brazil. Charge the
 * card the credential names, then send an order status message.
 *
 * @see https://developers.facebook.com/documentation/business-messaging/whatsapp/payments/payments-br/one-click-payments
 */
final class PaymentMethodReply extends IncomingMessage
{
    public const OFFSITE_CARD_PAY = 'offsite_card_pay';

    public function __construct(
        Envelope $envelope,
        public readonly ?string $paymentMethod,
        public readonly ?string $referenceId,
        public readonly ?string $credentialId,
        public readonly ?string $lastFourDigits,
        public readonly ?DateTimeImmutable $confirmedAt,
    ) {
        parent::__construct($envelope);
    }
}
