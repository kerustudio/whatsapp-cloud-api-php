<?php

declare(strict_types=1);

namespace KeruStudio\WhatsAppCloudApi\Messages\Interactive;

use KeruStudio\WhatsAppCloudApi\Exceptions\InvalidMessage;
use KeruStudio\WhatsAppCloudApi\Media\Media;
use KeruStudio\WhatsAppCloudApi\Messages\Interactive\Concerns\HasFooter;
use KeruStudio\WhatsAppCloudApi\Payments\OrderDetails;

/**
 * Asks the user to pay an order, in India or Brazil. Without a header image, WhatsApp shows
 * the first product's image; an order given only as a total shows the amount instead.
 *
 *     OrderDetailsMessage::to($customer)
 *         ->body('Your order is ready to pay.')
 *         ->details(OrderDetails::india('BM345A-12', GoodsType::Physical, new UpiIntent('main'))->order($order));
 *
 * Follow up with an {@see OrderStatusMessage} as the order progresses.
 *
 * @see https://developers.facebook.com/documentation/business-messaging/whatsapp/payments/payments-in/pg#step-1
 * @see https://developers.facebook.com/documentation/business-messaging/whatsapp/payments/payments-br/orders
 */
final class OrderDetailsMessage extends InteractiveMessage
{
    use HasFooter;

    private ?OrderDetails $details = null;

    public function image(Media|string $image): self
    {
        $message = clone $this;
        $message->header = Header::image($image);

        return $message;
    }

    public function details(OrderDetails $details): self
    {
        $message = clone $this;
        $message->details = $details;

        return $message;
    }

    protected function interactiveType(): string
    {
        return 'order_details';
    }

    protected function action(): array
    {
        $details = $this->details ?? throw InvalidMessage::missing('order details', $this);

        if ($this->header instanceof Header && ! $details->hasOrder()) {
            throw InvalidMessage::invalid('header image', "isn't shown for an order given only as a total");
        }

        return ['name' => 'review_and_pay', 'parameters' => $details->toArray()];
    }
}
