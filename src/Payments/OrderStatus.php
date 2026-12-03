<?php

declare(strict_types=1);

namespace KeruStudio\WhatsAppCloudApi\Payments;

/**
 * Where an order stands, as shown on its order details page.
 */
enum OrderStatus: string
{
    case Pending = 'pending';
    case Processing = 'processing';
    case PartiallyShipped = 'partially_shipped';
    case Shipped = 'shipped';
    case Completed = 'completed';
    case Canceled = 'canceled';

    public function isFinal(): bool
    {
        return $this === self::Completed || $this === self::Canceled;
    }

    /**
     * Whether Meta allows moving to the status: pending may move anywhere, processing and
     * the shipped statuses move among themselves or to a final status, and completed and
     * canceled orders stay put. Cancelling also fails once the user has paid.
     */
    public function canBecome(self $next): bool
    {
        return ! $this->isFinal() && $next !== self::Pending;
    }
}
