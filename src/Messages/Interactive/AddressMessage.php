<?php

declare(strict_types=1);

namespace KeruStudio\WhatsAppCloudApi\Messages\Interactive;

use KeruStudio\WhatsAppCloudApi\Commerce\DeliveryAddress;
use KeruStudio\WhatsAppCloudApi\Exceptions\InvalidMessage;
use KeruStudio\WhatsAppCloudApi\Messages\Interactive\Concerns\HasFooter;
use KeruStudio\WhatsAppCloudApi\Messages\Support\Assert;
use KeruStudio\WhatsAppCloudApi\Webhooks\Messages\AddressReply;

/**
 * Asks the user for a shipping address in a form, optionally prefilled or offering saved
 * addresses. Available to businesses in India and their Indian customers; the address comes
 * back as an {@see AddressReply}.
 *
 *     AddressMessage::to($customer)
 *         ->body("Thanks for your order! Where should we deliver it?")
 *         ->prefill(new DeliveryAddress(name: 'Asha', phoneNumber: '+919876543210'));
 *
 * @see https://developers.facebook.com/documentation/business-messaging/whatsapp/messages/address-messages
 */
final class AddressMessage extends InteractiveMessage
{
    use HasFooter;

    private string $country = 'IN';

    private ?DeliveryAddress $values = null;

    /** @var list<array{id: string, value: DeliveryAddress}> */
    private array $savedAddresses = [];

    /** @var array<string, string> */
    private array $validationErrors = [];

    public function header(string $text): self
    {
        $message = clone $this;
        $message->header = Header::text($text);

        return $message;
    }

    /**
     * The address's country as an ISO 3166 code. India, `IN`, is the default and, for now,
     * the only country Meta supports.
     */
    public function country(string $isoCode): self
    {
        if (preg_match('/^[A-Z]{2}$/', $isoCode) !== 1) {
            throw InvalidMessage::invalid('address country', "[{$isoCode}] is not a two-letter ISO country code");
        }

        $message = clone $this;
        $message->country = $isoCode;

        return $message;
    }

    /**
     * Values filled into the form, such as the user's name, or what they entered before
     * when sending the form back with validation errors.
     */
    public function prefill(DeliveryAddress $values): self
    {
        $message = clone $this;
        $message->values = $this->assertPinCode($values);

        return $message;
    }

    /**
     * An address the user can pick instead of filling the form; its ID comes back if they do.
     */
    public function savedAddress(string $id, DeliveryAddress $address): self
    {
        $message = clone $this;
        $message->savedAddresses[] = ['id' => Assert::filled($id, 'saved address ID'), 'value' => $this->assertPinCode($address)];

        return $message;
    }

    /**
     * Marks a field wrong, such as `invalid('in_pin_code', 'We could not locate this pin
     * code.')`; the user can't submit until it is fixed.
     */
    public function invalid(string $field, string $error): self
    {
        if (! DeliveryAddress::isField($field)) {
            throw InvalidMessage::invalid("address field [{$field}]", 'is not one of the address message fields');
        }

        $message = clone $this;
        $message->validationErrors[$field] = Assert::filled($error, 'validation error');

        return $message;
    }

    protected function interactiveType(): string
    {
        return 'address_message';
    }

    protected function action(): array
    {
        $parameters = ['country' => $this->country];

        if ($this->values instanceof DeliveryAddress) {
            $parameters['values'] = $this->values->toArray();
        }

        if ($this->savedAddresses !== []) {
            $parameters['saved_addresses'] = array_map(
                static fn (array $saved): array => ['id' => $saved['id'], 'value' => $saved['value']->toArray()],
                $this->savedAddresses,
            );
        }

        if ($this->validationErrors !== []) {
            $parameters['validation_errors'] = $this->validationErrors;
        }

        return ['name' => 'address_message', 'parameters' => $parameters];
    }

    private function assertPinCode(DeliveryAddress $address): DeliveryAddress
    {
        if ($address->pinCode !== null && mb_strlen($address->pinCode) > DeliveryAddress::MAX_PIN_CODE_LENGTH) {
            throw InvalidMessage::invalid('pin code', 'can be at most '.DeliveryAddress::MAX_PIN_CODE_LENGTH.' characters');
        }

        return $address;
    }
}
