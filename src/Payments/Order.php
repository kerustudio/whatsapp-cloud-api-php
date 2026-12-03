<?php

declare(strict_types=1);

namespace KeruStudio\WhatsAppCloudApi\Payments;

use DateTimeInterface;
use KeruStudio\WhatsAppCloudApi\Exceptions\InvalidMessage;
use KeruStudio\WhatsAppCloudApi\Messages\Support\Assert;

/**
 * The items of an order and the charges on them. The subtotal and total are worked out
 * from the items, so they always add up the way Meta checks.
 *
 *     Order::of(new OrderItem('Bread', Amount::of(10000), retailerId: 'SKU-1'))
 *         ->tax(new Charge(Amount::of(1000), 'GST'))
 *         ->shipping(new Charge(Amount::of(1000)));
 */
final readonly class Order
{
    public const MAX_EXPIRATION_DESCRIPTION_LENGTH = 120;

    /**
     * @param  list<OrderItem>  $items
     */
    private function __construct(
        public array $items,
        public Charge $tax,
        public ?Charge $shipping = null,
        public ?Discount $discount = null,
        public ?string $catalogId = null,
        public ?DateTimeInterface $expiresAt = null,
        public ?string $expirationDescription = null,
        public bool $isQuickPay = false,
    ) {}

    public static function of(OrderItem $item, OrderItem ...$more): self
    {
        return new self([$item, ...array_values($more)], new Charge(Amount::zero()));
    }

    public function add(OrderItem $item): self
    {
        return $this->with(items: [...$this->items, $item]);
    }

    /**
     * The order's tax; zero, which hides the tax line, until set.
     */
    public function tax(Charge $tax): self
    {
        return $this->with(tax: $tax);
    }

    public function shipping(Charge $shipping): self
    {
        return $this->with(shipping: $shipping);
    }

    public function discount(Discount $discount): self
    {
        return $this->with(discount: $discount);
    }

    /**
     * The catalog the items' retailer IDs come from.
     */
    public function catalog(string $catalogId): self
    {
        return $this->with(catalogId: Assert::filled($catalogId, 'catalog ID'));
    }

    /**
     * Disables paying after the given time, at least 5 minutes ahead, with a line saying so.
     */
    public function expiresAt(DateTimeInterface $at, string $description): self
    {
        return $this->with(
            expiresAt: $at,
            expirationDescription: Assert::text($description, self::MAX_EXPIRATION_DESCRIPTION_LENGTH, 'expiration description'),
        );
    }

    /**
     * Shows only "Pay now", without "Review and pay". India only.
     */
    public function quickPay(): self
    {
        return $this->with(isQuickPay: true);
    }

    public function subtotal(): Amount
    {
        return array_reduce($this->items, static fn (Amount $sum, OrderItem $item): Amount => $sum->plus($item->total()), Amount::zero());
    }

    /**
     * The subtotal plus tax and shipping, less the discount.
     */
    public function total(): Amount
    {
        $total = $this->subtotal()->plus($this->tax->amount);

        if ($this->shipping instanceof Charge) {
            $total = $total->plus($this->shipping->amount);
        }

        if (! $this->discount instanceof Discount) {
            return $total;
        }

        if ($this->discount->amount->value > $total->value) {
            throw InvalidMessage::invalid('discount', 'is more than the order total');
        }

        return $total->minus($this->discount->amount);
    }

    /**
     * @return array<string, mixed>
     */
    public function toArray(): array
    {
        $order = ['status' => OrderStatus::Pending->value];

        if ($this->isQuickPay) {
            $order['type'] = 'quick_pay';
        }

        if ($this->catalogId !== null) {
            $order['catalog_id'] = $this->catalogId;
        }

        if ($this->expiresAt instanceof DateTimeInterface) {
            $order['expiration'] = ['timestamp' => (string) $this->expiresAt->getTimestamp(), 'description' => $this->expirationDescription];
        }

        $order['items'] = array_map(static fn (OrderItem $item): array => $item->toArray(), $this->items);
        $order['subtotal'] = $this->subtotal()->toArray();
        $order['tax'] = $this->tax->toArray();

        if ($this->shipping instanceof Charge) {
            $order['shipping'] = $this->shipping->toArray();
        }

        if ($this->discount instanceof Discount) {
            $order['discount'] = $this->discount->toArray();
        }

        return $order;
    }

    /**
     * @param  list<OrderItem>|null  $items
     */
    private function with(
        ?array $items = null,
        ?Charge $tax = null,
        ?Charge $shipping = null,
        ?Discount $discount = null,
        ?string $catalogId = null,
        ?DateTimeInterface $expiresAt = null,
        ?string $expirationDescription = null,
        ?bool $isQuickPay = null,
    ): self {
        return new self(
            $items ?? $this->items,
            $tax ?? $this->tax,
            $shipping ?? $this->shipping,
            $discount ?? $this->discount,
            $catalogId ?? $this->catalogId,
            $expiresAt ?? $this->expiresAt,
            $expirationDescription ?? $this->expirationDescription,
            $isQuickPay ?? $this->isQuickPay,
        );
    }
}
