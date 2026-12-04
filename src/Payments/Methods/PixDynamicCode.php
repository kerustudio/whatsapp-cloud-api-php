<?php

declare(strict_types=1);

namespace KeruStudio\WhatsAppCloudApi\Payments\Methods;

use KeruStudio\WhatsAppCloudApi\Messages\Support\Assert;

/**
 * A dynamic Pix code the user copies into their bank app, in Brazil. The merchant name and
 * key are shown for information. With {@see PixFlow::AppSwitch}, the user can instead pay in
 * their bank app, which WhatsApp opens for them.
 *
 * @see https://developers.facebook.com/documentation/business-messaging/whatsapp/payments/payments-br/offsite-pix
 */
final readonly class PixDynamicCode implements PaymentMethod
{
    use BrazilPaymentSetting;

    public function __construct(
        public string $code,
        public string $merchantName,
        public string $key,
        public PixKeyType $keyType,
        public ?PixFlow $flow = null,
    ) {
        Assert::filled($code, 'Pix code');
        Assert::filled($merchantName, 'Pix merchant name');
        Assert::filled($key, 'Pix key');
    }

    protected function settingType(): string
    {
        return 'pix_dynamic_code';
    }

    protected function setting(): array
    {
        $setting = ['code' => $this->code, 'merchant_name' => $this->merchantName, 'key' => $this->key, 'key_type' => $this->keyType->value];

        return $this->flow instanceof PixFlow ? [...$setting, 'flow_type' => $this->flow->value] : $setting;
    }
}
