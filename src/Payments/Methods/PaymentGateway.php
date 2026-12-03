<?php

declare(strict_types=1);

namespace KeruStudio\WhatsAppCloudApi\Payments\Methods;

use KeruStudio\WhatsAppCloudApi\Exceptions\InvalidMessage;
use KeruStudio\WhatsAppCloudApi\Messages\Support\Assert;
use KeruStudio\WhatsAppCloudApi\Payments\PaymentRegion;

/**
 * Payment through a gateway linked in Meta Business Suite, in India. The configuration
 * name must match one set up there. Gateway fields given here come back in payment
 * webhooks and lookups.
 *
 * @see https://developers.facebook.com/documentation/business-messaging/whatsapp/payments/payments-in/pg
 */
final readonly class PaymentGateway implements PaymentMethod
{
    public const MAX_CONFIGURATION_LENGTH = 60;

    /**
     * @param  array<string, string|array<string, string>>  $fields
     * @param  list<PaymentOption>  $options
     */
    private function __construct(
        public string $type,
        public string $configuration,
        public array $fields = [],
        public ?UpiApp $preferredApp = null,
        public array $options = [],
    ) {
        Assert::text($configuration, self::MAX_CONFIGURATION_LENGTH, 'payment configuration');
    }

    /**
     * @param  array<string, string>  $notes  up to 15, of up to 256 characters each
     * @param  string|null  $receipt  your receipt number, up to 40 characters
     */
    public static function razorpay(string $configuration, array $notes = [], ?string $receipt = null): self
    {
        if (count($notes) > 15) {
            throw InvalidMessage::count('Razorpay notes', 0, 15);
        }

        foreach ($notes as $key => $note) {
            Assert::text($note, 256, "Razorpay note [{$key}]");
        }

        $fields = $notes === [] ? [] : ['notes' => $notes];

        if ($receipt !== null) {
            $fields['receipt'] = Assert::text($receipt, 40, 'Razorpay receipt');
        }

        return new self('razorpay', $configuration, $fields);
    }

    /**
     * @param  string  ...$udf  up to 4 user-defined fields of up to 255 characters
     */
    public static function payu(string $configuration, string ...$udf): self
    {
        return new self('payu', $configuration, self::numbered('udf', array_values($udf), 4, 255, 'PayU UDF'));
    }

    /**
     * @param  string  ...$extra  up to 2 fields of up to 180 characters
     */
    public static function zaakpay(string $configuration, string ...$extra): self
    {
        return new self('zaakpay', $configuration, self::numbered('extra', array_values($extra), 2, 180, 'Zaakpay extra field'));
    }

    /**
     * @param  string  ...$additionalInfo  up to 7 fields of up to 120 characters
     */
    public static function billdesk(string $configuration, string ...$additionalInfo): self
    {
        return new self('billdesk', $configuration, self::numbered('additional_info', array_values($additionalInfo), 7, 120, 'BillDesk additional info'));
    }

    /**
     * Lists the UPI app first among the user's choices.
     */
    public function preferApp(UpiApp $app): self
    {
        return new self($this->type, $this->configuration, $this->fields, $app, $this->options);
    }

    /**
     * Offers only these options, such as only web checkout for amounts over UPI's limit.
     */
    public function only(PaymentOption $option, PaymentOption ...$more): self
    {
        return new self($this->type, $this->configuration, $this->fields, $this->preferredApp, [$option, ...array_values($more)]);
    }

    public function supports(PaymentRegion $region): bool
    {
        return $region === PaymentRegion::India;
    }

    public function parameters(PaymentRegion $region): array
    {
        $gateway = ['type' => $this->type, 'configuration_name' => $this->configuration];

        if ($this->fields !== []) {
            $gateway[$this->type] = $this->fields;
        }

        if ($this->preferredApp instanceof UpiApp) {
            $gateway['preferred_payment_methods'] = [['method' => $this->preferredApp->value]];
        }

        if ($this->options !== []) {
            $gateway['enabled_payment_options'] = array_map(static fn (PaymentOption $option): string => $option->value, $this->options);
        }

        return ['payment_settings' => [['type' => 'payment_gateway', 'payment_gateway' => $gateway]]];
    }

    /**
     * @param  list<string>  $values
     * @return array<string, string>
     */
    private static function numbered(string $prefix, array $values, int $max, int $limit, string $what): array
    {
        if (count($values) > $max) {
            throw InvalidMessage::count("{$what}s", 0, $max);
        }

        $fields = [];

        foreach ($values as $index => $value) {
            $fields[$prefix.($index + 1)] = Assert::text($value, $limit, $what);
        }

        return $fields;
    }
}
