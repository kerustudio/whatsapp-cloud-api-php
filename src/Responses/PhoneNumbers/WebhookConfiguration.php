<?php

declare(strict_types=1);

namespace KeruStudio\WhatsAppCloudApi\Responses\PhoneNumbers;

use KeruStudio\WhatsAppCloudApi\Support\Data;

/**
 * Where a phone number's webhooks go: its own alternate callback URL first, then its business
 * account's, then the app's. Meta leaves out the levels without one.
 *
 * @see https://developers.facebook.com/documentation/business-messaging/whatsapp/webhooks/override#get-phone-number-alternate-callback
 */
final readonly class WebhookConfiguration
{
    public function __construct(
        public ?string $phoneNumber,
        public ?string $businessAccount,
        public ?string $application,
    ) {}

    /**
     * @param  array<string, mixed>  $data
     */
    public static function from(array $data): self
    {
        return new self(
            Data::string($data, 'phone_number'),
            Data::string($data, 'whatsapp_business_account'),
            Data::string($data, 'application'),
        );
    }

    /**
     * The URL Meta sends this number's webhooks to.
     */
    public function effectiveUrl(): ?string
    {
        return $this->phoneNumber ?? $this->businessAccount ?? $this->application;
    }
}
