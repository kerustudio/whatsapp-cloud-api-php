<?php

declare(strict_types=1);

namespace KeruStudio\WhatsAppCloudApi\Payments\Methods;

use KeruStudio\WhatsAppCloudApi\Payments\PaymentRegion;

/**
 * @internal A Brazilian payment setting: `{type: <name>, <name>: {...}}`.
 */
trait BrazilPaymentSetting
{
    public function supports(PaymentRegion $region): bool
    {
        return $region === PaymentRegion::Brazil;
    }

    public function parameters(PaymentRegion $region): array
    {
        return ['payment_settings' => [['type' => $this->settingType(), $this->settingType() => $this->setting()]]];
    }

    abstract protected function settingType(): string;

    /**
     * @return array<string, string>
     */
    abstract protected function setting(): array;
}
