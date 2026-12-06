<?php

declare(strict_types=1);

namespace KeruStudio\WhatsAppCloudApi\Testing;

use KeruStudio\WhatsAppCloudApi\Contracts\Resources\PaymentConfigurationsContract;
use KeruStudio\WhatsAppCloudApi\Payments\GatewayProvider;
use KeruStudio\WhatsAppCloudApi\Responses\Payments\OAuthLink;
use KeruStudio\WhatsAppCloudApi\Responses\Payments\PaymentConfiguration;

/**
 * Keeps configurations in memory. Gateway configurations start as needing connection, and UPI
 * handles as active. {@see activate()} stands in for the merchant finishing the link.
 */
final class PaymentConfigurationsFake implements PaymentConfigurationsContract
{
    /** @var array<string, PaymentConfiguration> */
    private array $configurations = [];

    /** @var array<string, string> */
    private array $dataEndpoints = [];

    public function list(): array
    {
        return array_values($this->configurations);
    }

    public function retrieve(string $name): ?PaymentConfiguration
    {
        return $this->configurations[$name] ?? null;
    }

    public function createForGateway(string $name, GatewayProvider $provider, ?string $merchantCategoryCode = null, ?string $purposeCode = null, ?string $redirectUrl = null): OAuthLink
    {
        $this->store($name, PaymentConfiguration::NEEDS_CONNECTING, $provider->value, null, $merchantCategoryCode, $purposeCode);

        return $this->regenerateLink($name, $redirectUrl);
    }

    public function createForUpiVpa(string $name, string $merchantVpa, ?string $merchantCategoryCode = null, ?string $purposeCode = null): void
    {
        $this->store($name, PaymentConfiguration::ACTIVE, 'upi_vpa', $merchantVpa, $merchantCategoryCode, $purposeCode);
    }

    public function setDataEndpoint(string $name, string $url): void
    {
        $this->dataEndpoints[$name] = $url;
    }

    public function regenerateLink(string $name, ?string $redirectUrl = null): OAuthLink
    {
        return new OAuthLink('https://www.facebook.com/payment/onboarding/init/?configuration='.rawurlencode($name), null);
    }

    public function delete(string $name): void
    {
        unset($this->configurations[$name], $this->dataEndpoints[$name]);
    }

    public function activate(string $name): void
    {
        $current = $this->configurations[$name] ?? null;

        if ($current instanceof PaymentConfiguration) {
            $this->store($name, PaymentConfiguration::ACTIVE, $current->providerName, $current->merchantVpa, $current->merchantCategoryCode, $current->purposeCode);
        }
    }

    public function dataEndpoint(string $name): ?string
    {
        return $this->dataEndpoints[$name] ?? null;
    }

    private function store(string $name, string $status, ?string $provider, ?string $merchantVpa, ?string $merchantCategoryCode, ?string $purposeCode): void
    {
        $this->configurations[$name] = new PaymentConfiguration($name, $status, $provider, null, $merchantVpa, $merchantCategoryCode, null, $purposeCode, null, null, null);
    }
}
