<?php

declare(strict_types=1);

namespace KeruStudio\WhatsAppCloudApi\Payments;

use KeruStudio\WhatsAppCloudApi\Exceptions\InvalidMessage;
use KeruStudio\WhatsAppCloudApi\Messages\Support\Assert;
use KeruStudio\WhatsAppCloudApi\Payments\Methods\PixFlow;

/**
 * What a payment request template button collects, in Brazil: a Pix code, a boleto, a
 * payment link, or a one-click card payment. WhatsApp keeps the button active after the
 * code or link expires, so manage expiry yourself.
 *
 * @see https://developers.facebook.com/documentation/business-messaging/whatsapp/payments/payments-br/payment-request-cta
 */
final readonly class PaymentRequest
{
    /**
     * @param  array<string, string>  $setting
     */
    private function __construct(
        public PaymentRequestType $type,
        private array $setting,
        public ?Amount $total = null,
    ) {}

    /**
     * @param  Amount|null  $total  shown to the user when given
     */
    public static function pix(string $code, ?PixFlow $flow = null, ?Amount $total = null): self
    {
        $setting = ['code' => Assert::filled($code, 'Pix code')];

        if ($flow instanceof PixFlow) {
            $setting['flow_type'] = $flow->value;
        }

        return new self(PaymentRequestType::Pix, $setting, $total);
    }

    public static function boleto(string $digitableLine): self
    {
        return new self(PaymentRequestType::Boleto, ['digitable_line' => Assert::filled($digitableLine, 'boleto digitable line')]);
    }

    public static function link(string $uri): self
    {
        return new self(PaymentRequestType::PaymentLink, ['uri' => Assert::url($uri, 'payment link')]);
    }

    /**
     * Charges a card the business holds once the user confirms its last four digits. The
     * credential ID, when given, comes back in the confirmation webhook.
     */
    public static function card(string $lastFourDigits, Amount $total, ?string $credentialId = null): self
    {
        if (preg_match('/^\d{4}$/', $lastFourDigits) !== 1) {
            throw InvalidMessage::invalid('card last four digits', "[{$lastFourDigits}] is not four digits");
        }

        $setting = ['last_four_digits' => $lastFourDigits];

        if ($credentialId !== null) {
            $setting['credential_id'] = Assert::filled($credentialId, 'card credential ID');
        }

        return new self(PaymentRequestType::Card, $setting, $total);
    }

    /**
     * @return array<string, mixed>
     */
    public function toArray(): array
    {
        $request = $this->total instanceof Amount
            ? ['currency' => PaymentRegion::Brazil->currency(), 'total_amount' => $this->total->toArray()]
            : [];

        return [...$request, 'payment_setting' => ['type' => $this->type->value, $this->type->value => $this->setting]];
    }
}
