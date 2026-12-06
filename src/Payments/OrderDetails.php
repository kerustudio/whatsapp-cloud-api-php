<?php

declare(strict_types=1);

namespace KeruStudio\WhatsAppCloudApi\Payments;

use KeruStudio\WhatsAppCloudApi\Commerce\DeliveryAddress;
use KeruStudio\WhatsAppCloudApi\Exceptions\InvalidMessage;
use KeruStudio\WhatsAppCloudApi\Messages\Support\Assert;
use KeruStudio\WhatsAppCloudApi\Payments\Methods\PaymentMethod;

/**
 * What the user is asked to pay: the order, its total and how to pay it. Sent in an
 * order details message or a template's order details button.
 *
 *     OrderDetails::india('BM345A-12', GoodsType::Digital, PaymentGateway::razorpay('main'))
 *         ->order(Order::of(new OrderItem('Course', Amount::of(49900), retailerId: 'C-1'))->catalog('1537035643838784'));
 *
 *     OrderDetails::brazil('PED-981', GoodsType::Digital, new PaymentLink('https://pay.example.com/981'))
 *         ->total(Amount::of(50000));
 *
 * @see https://developers.facebook.com/documentation/business-messaging/whatsapp/payments/payments-in/pg#step-1
 * @see https://developers.facebook.com/documentation/business-messaging/whatsapp/payments/payments-br/orders
 */
final readonly class OrderDetails
{
    /** Items with their own images are limited to 10 per order. */
    public const MAX_ITEMS_WITH_IMAGES = 10;

    /**
     * @param  list<Beneficiary>  $beneficiaries
     * @param  list<DeliveryAddress>|null  $shippingAddresses
     */
    private function __construct(
        public PaymentRegion $region,
        public string $referenceId,
        public GoodsType $goods,
        public ?PaymentMethod $payment,
        public ?Order $order = null,
        public ?Amount $amount = null,
        public array $beneficiaries = [],
        public ?array $shippingAddresses = null,
    ) {
        $this->assertReference();

        if ($payment instanceof PaymentMethod && ! $payment->supports($region)) {
            throw InvalidMessage::invalid('payment method', 'is not offered in '.$region->name);
        }
    }

    /**
     * An order paid in rupees. The reference is unique per message: add a sequence number,
     * such as `BM345A-12`, to send the same order again.
     */
    public static function india(string $referenceId, GoodsType $goods, PaymentMethod $payment): self
    {
        return new self(PaymentRegion::India, $referenceId, $goods, $payment);
    }

    /**
     * An order paid in reais. The reference is unique per message.
     */
    public static function brazil(string $referenceId, GoodsType $goods, ?PaymentMethod $payment = null): self
    {
        return new self(PaymentRegion::Brazil, $referenceId, $goods, $payment);
    }

    public function order(Order $order): self
    {
        if ($this->amount instanceof Amount) {
            throw InvalidMessage::invalid('order', "can't be added to an order details given only a total");
        }

        return new self($this->region, $this->referenceId, $this->goods, $this->payment, $order, null, $this->beneficiaries, $this->shippingAddresses);
    }

    /**
     * Asks for an amount without listing items, in Brazil. With an order, the total comes
     * from it.
     */
    public function total(Amount $amount): self
    {
        if ($this->region !== PaymentRegion::Brazil) {
            throw InvalidMessage::invalid('total without an order', 'is only offered in Brazil');
        }

        if ($this->order instanceof Order) {
            throw InvalidMessage::invalid('total', 'comes from the order');
        }

        return new self($this->region, $this->referenceId, $this->goods, $this->payment, null, $amount, $this->beneficiaries, $this->shippingAddresses);
    }

    /**
     * Who receives the shipped goods, in India.
     */
    public function beneficiary(Beneficiary $beneficiary): self
    {
        if ($this->region !== PaymentRegion::India) {
            throw InvalidMessage::invalid('beneficiary', 'is only for orders in India');
        }

        return new self($this->region, $this->referenceId, $this->goods, $this->payment, $this->order, $this->amount, [...$this->beneficiaries, $beneficiary], $this->shippingAddresses);
    }

    /**
     * Where a checkout button order of physical goods may ship, in India: the addresses you
     * know for the user, or none to let them enter one.
     */
    public function shipping(DeliveryAddress ...$knownAddresses): self
    {
        if ($this->region !== PaymentRegion::India) {
            throw InvalidMessage::invalid('shipping info', 'is only for orders in India');
        }

        return new self($this->region, $this->referenceId, $this->goods, $this->payment, $this->order, $this->amount, $this->beneficiaries, array_values($knownAddresses));
    }

    public function hasOrder(): bool
    {
        return $this->order instanceof Order;
    }

    public function totalAmount(): ?Amount
    {
        return $this->order?->total() ?? $this->amount;
    }

    /**
     * The `parameters` of the `review_and_pay` action.
     *
     * @return array<string, mixed>
     */
    public function toArray(): array
    {
        $total = $this->totalAmount() ?? throw InvalidMessage::invalid('order details', 'needs an order or, in Brazil, a total');

        if ($this->order instanceof Order) {
            $this->assertItems($this->order);
        }

        $parameters = ['reference_id' => $this->referenceId, 'type' => $this->goods->value];

        if ($this->beneficiaries !== []) {
            $parameters['beneficiaries'] = array_map(static fn (Beneficiary $beneficiary): array => $beneficiary->toArray(), $this->beneficiaries);
        }

        if ($this->region === PaymentRegion::Brazil) {
            $parameters['payment_type'] = 'br';
        }

        $parameters = [
            ...$parameters,
            ...($this->payment?->parameters($this->region) ?? []),
            ...($this->shippingAddresses === null ? [] : ['shipping_info' => [
                'country' => 'IN',
                'addresses' => array_map(static fn (DeliveryAddress $address): array => $address->toArray(), $this->shippingAddresses),
            ]]),
            'currency' => $this->region->currency(),
            'total_amount' => $total->toArray(),
        ];

        return $this->order instanceof Order ? [...$parameters, 'order' => $this->order->toArray()] : $parameters;
    }

    private function assertReference(): void
    {
        Assert::text($this->referenceId, $this->region->maxReferenceLength(), 'reference ID');

        if (preg_match('/^[A-Za-z0-9_.-]+$/', $this->referenceId) !== 1) {
            throw InvalidMessage::invalid('reference ID', "[{$this->referenceId}] may only hold English letters, numbers, underscores, dashes and dots");
        }
    }

    private function assertItems(Order $order): void
    {
        if ($order->isQuickPay && $this->region !== PaymentRegion::India) {
            throw InvalidMessage::invalid('quick pay', 'is only offered in India');
        }

        $withImages = array_filter($order->items, static fn (OrderItem $item): bool => $item->imageUrl !== null);

        if (count($withImages) > self::MAX_ITEMS_WITH_IMAGES) {
            throw InvalidMessage::count('order items with images', 0, self::MAX_ITEMS_WITH_IMAGES);
        }

        foreach ($order->items as $item) {
            match ($this->region) {
                PaymentRegion::India => $this->assertIndianItem($item, $order),
                PaymentRegion::Brazil => $item->retailerId ?? throw InvalidMessage::invalid("item [{$item->name}]", 'needs a retailer ID in Brazil'),
            };
        }
    }

    private function assertIndianItem(OrderItem $item, Order $order): void
    {
        if ($item->imageUrl !== null && ($item->retailerId !== null || $order->catalogId !== null)) {
            throw InvalidMessage::invalid("item [{$item->name}]", "can't have its own image with a retailer ID or catalog");
        }

        if ($order->catalogId === null && ! $item->namesImporter()) {
            throw InvalidMessage::invalid("item [{$item->name}]", 'needs its country of origin, importer name and importer address without a catalog');
        }
    }
}
