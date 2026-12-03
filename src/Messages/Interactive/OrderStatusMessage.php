<?php

declare(strict_types=1);

namespace KeruStudio\WhatsAppCloudApi\Messages\Interactive;

use DateTimeInterface;
use KeruStudio\WhatsAppCloudApi\Exceptions\InvalidMessage;
use KeruStudio\WhatsAppCloudApi\Messages\Interactive\Concerns\HasFooter;
use KeruStudio\WhatsAppCloudApi\Messages\Support\Assert;
use KeruStudio\WhatsAppCloudApi\Payments\OrderStatus;
use KeruStudio\WhatsAppCloudApi\Payments\PaymentStatus;

/**
 * Updates an order sent in an {@see OrderDetailsMessage}. The order details page shows the
 * latest status sent this way, so send updates as these rather than as text.
 *
 *     OrderStatusMessage::to($customer)
 *         ->body('Your order is on its way.')
 *         ->reference('BM345A-12')
 *         ->status(OrderStatus::Shipped);
 *
 * Meta answers a move {@see OrderStatus::canBecome()} refuses with error 2046, and
 * cancelling a paid order with error 2047.
 *
 * @see https://developers.facebook.com/documentation/business-messaging/whatsapp/payments/payments-in/pg#step-6
 * @see https://developers.facebook.com/documentation/business-messaging/whatsapp/payments/payments-br/orders#order-status
 */
final class OrderStatusMessage extends InteractiveMessage
{
    use HasFooter;

    public const MAX_DESCRIPTION_LENGTH = 120;

    private ?string $referenceId = null;

    /** @var array{status: string, description?: string}|null */
    private ?array $order = null;

    /** @var array{status: string, timestamp?: int}|null */
    private ?array $payment = null;

    /**
     * The reference ID of the order details message being updated.
     */
    public function reference(string $referenceId): self
    {
        $message = clone $this;
        $message->referenceId = Assert::filled($referenceId, 'reference ID');

        return $message;
    }

    /**
     * The order's new status, with an optional line for its page, such as why it was
     * canceled.
     */
    public function status(OrderStatus $status, ?string $description = null): self
    {
        $message = clone $this;
        $message->order = $description === null
            ? ['status' => $status->value]
            : ['status' => $status->value, 'description' => Assert::text($description, self::MAX_DESCRIPTION_LENGTH, 'status description')];

        return $message;
    }

    /**
     * The payment's status, in Brazil, such as captured once the payment went through.
     */
    public function payment(PaymentStatus $status, ?DateTimeInterface $at = null): self
    {
        $message = clone $this;
        $message->payment = $at instanceof DateTimeInterface
            ? ['status' => $status->value, 'timestamp' => $at->getTimestamp()]
            : ['status' => $status->value];

        return $message;
    }

    protected function interactiveType(): string
    {
        return 'order_status';
    }

    protected function action(): array
    {
        $parameters = ['reference_id' => $this->referenceId ?? throw InvalidMessage::missing('reference ID', $this)];

        if ($this->order !== null) {
            $parameters['order'] = $this->order;
        }

        if ($this->payment !== null) {
            $parameters['payment'] = $this->payment;
        }

        return ['name' => 'review_order', 'parameters' => $parameters];
    }
}
