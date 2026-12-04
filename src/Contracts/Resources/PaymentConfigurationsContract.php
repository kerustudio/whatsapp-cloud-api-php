<?php

declare(strict_types=1);

namespace KeruStudio\WhatsAppCloudApi\Contracts\Resources;

use KeruStudio\WhatsAppCloudApi\Payments\GatewayProvider;
use KeruStudio\WhatsAppCloudApi\Responses\Payments\OAuthLink;
use KeruStudio\WhatsAppCloudApi\Responses\Payments\PaymentConfiguration;

interface PaymentConfigurationsContract
{
    /**
     * @return list<PaymentConfiguration>
     */
    public function list(): array;

    public function retrieve(string $name): ?PaymentConfiguration;

    public function createForGateway(string $name, GatewayProvider $provider, ?string $merchantCategoryCode = null, ?string $purposeCode = null, ?string $redirectUrl = null): OAuthLink;

    public function createForUpiVpa(string $name, string $merchantVpa, ?string $merchantCategoryCode = null, ?string $purposeCode = null): void;

    public function setDataEndpoint(string $name, string $url): void;

    public function regenerateLink(string $name, ?string $redirectUrl = null): OAuthLink;

    public function delete(string $name): void;
}
