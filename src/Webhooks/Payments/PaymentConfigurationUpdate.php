<?php

declare(strict_types=1);

namespace KeruStudio\WhatsAppCloudApi\Webhooks\Payments;

use DateTimeImmutable;
use KeruStudio\WhatsAppCloudApi\Responses\Payments\PaymentConfiguration;
use KeruStudio\WhatsAppCloudApi\Webhooks\ChangeValue;
use KeruStudio\WhatsAppCloudApi\Webhooks\Concerns\DedupesByContent;
use KeruStudio\WhatsAppCloudApi\Webhooks\Update;

/**
 * A payment configuration's status changed, such as once the merchant linked their gateway.
 * Subscribe the app to `payment_configuration_update` to receive it.
 */
final readonly class PaymentConfigurationUpdate implements ChangeValue, Update
{
    use DedupesByContent;

    public const FIELD = 'payment_configuration_update';

    public function __construct(
        public PaymentConfiguration $configuration,
        public ?DateTimeImmutable $at = null,
    ) {}

    public static function from(array $value, ?DateTimeImmutable $at = null): self
    {
        return new self(PaymentConfiguration::from($value), $at);
    }
}
