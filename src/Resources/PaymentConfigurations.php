<?php

declare(strict_types=1);

namespace KeruStudio\WhatsAppCloudApi\Resources;

use KeruStudio\WhatsAppCloudApi\Contracts\Resources\PaymentConfigurationsContract;
use KeruStudio\WhatsAppCloudApi\Contracts\TransporterContract;
use KeruStudio\WhatsAppCloudApi\Payments\GatewayProvider;
use KeruStudio\WhatsAppCloudApi\Payments\Methods\PaymentGateway;
use KeruStudio\WhatsAppCloudApi\Responses\Payments\OAuthLink;
use KeruStudio\WhatsAppCloudApi\Responses\Payments\PaymentConfiguration;
use KeruStudio\WhatsAppCloudApi\Support\Data;
use KeruStudio\WhatsAppCloudApi\Support\Guard;
use KeruStudio\WhatsAppCloudApi\Transporters\Payload;

/**
 * The business account's payment configurations in India: a payment gateway account or a
 * UPI handle, named in order details messages. Meta refuses these calls until the
 * WhatsApp Payments terms are accepted (error 131005, with the link in its details).
 *
 * @see https://developers.facebook.com/documentation/business-messaging/whatsapp/payments/payments-in/onboarding-apis
 */
final readonly class PaymentConfigurations implements PaymentConfigurationsContract
{
    public function __construct(
        private TransporterContract $transporter,
        private string $businessAccountId,
    ) {}

    public function list(): array
    {
        $data = $this->transporter->request(Payload::get($this->businessAccountId.'/payment_configurations'));

        return array_map(PaymentConfiguration::from(...), Data::objects(Data::objects($data, 'data')[0] ?? [], 'payment_configurations'));
    }

    public function retrieve(string $name): ?PaymentConfiguration
    {
        $data = $this->transporter->request(Payload::get($this->path().'/'.rawurlencode($this->name($name))));
        $configuration = Data::objects($data, 'data')[0] ?? null;

        return $configuration === null ? null : PaymentConfiguration::from($configuration);
    }

    /**
     * Creates a configuration for a gateway account and returns the link where the merchant
     * connects it. They come back to the redirect URL when done.
     */
    public function createForGateway(string $name, GatewayProvider $provider, ?string $merchantCategoryCode = null, ?string $purposeCode = null, ?string $redirectUrl = null): OAuthLink
    {
        $body = $this->configuration($name, $merchantCategoryCode, $purposeCode);
        $body['provider_name'] = $provider->value;

        if ($redirectUrl !== null) {
            $body['redirect_url'] = Guard::filled($redirectUrl, 'redirect URL');
        }

        return OAuthLink::from($this->transporter->request(Payload::post($this->path(), $body)));
    }

    /**
     * Creates a configuration paid to the merchant's UPI handle, such as `shop@okbank`.
     */
    public function createForUpiVpa(string $name, string $merchantVpa, ?string $merchantCategoryCode = null, ?string $purposeCode = null): void
    {
        $body = $this->configuration($name, $merchantCategoryCode, $purposeCode);
        $body['provider_name'] = 'upi_vpa';
        $body['merchant_vpa'] = Guard::filled($merchantVpa, 'merchant VPA');

        $this->transporter->request(Payload::post($this->path(), $body));
    }

    /**
     * The endpoint checkout button templates call for coupons, shipping and inventory.
     */
    public function setDataEndpoint(string $name, string $url): void
    {
        $this->transporter->request(Payload::post(
            $this->path().'/'.rawurlencode($this->name($name)),
            ['data_endpoint_url' => Guard::filled($url, 'data endpoint URL')],
        ));
    }

    /**
     * A new link to connect a gateway configuration, after the last one expired.
     */
    public function regenerateLink(string $name, ?string $redirectUrl = null): OAuthLink
    {
        $body = ['configuration_name' => $this->name($name)];

        if ($redirectUrl !== null) {
            $body['redirect_url'] = Guard::filled($redirectUrl, 'redirect URL');
        }

        return OAuthLink::from($this->transporter->request(Payload::post($this->businessAccountId.'/generate_payment_configuration_oauth_link', $body)));
    }

    public function delete(string $name): void
    {
        $this->transporter->request(Payload::delete($this->path(), body: ['configuration_name' => $this->name($name)]));
    }

    /**
     * @return array<string, string>
     */
    private function configuration(string $name, ?string $merchantCategoryCode, ?string $purposeCode): array
    {
        $body = ['configuration_name' => $this->name($name)];

        if ($purposeCode !== null) {
            $body['purpose_code'] = Guard::filled($purposeCode, 'purpose code');
        }

        if ($merchantCategoryCode !== null) {
            $body['merchant_category_code'] = Guard::filled($merchantCategoryCode, 'merchant category code');
        }

        return $body;
    }

    private function name(string $name): string
    {
        return Guard::text($name, PaymentGateway::MAX_CONFIGURATION_LENGTH, 'payment configuration name');
    }

    private function path(): string
    {
        return $this->businessAccountId.'/payment_configuration';
    }
}
