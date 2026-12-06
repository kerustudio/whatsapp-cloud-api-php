<?php

declare(strict_types=1);

namespace KeruStudio\WhatsAppCloudApi\Webhooks\Statuses;

use DateTimeImmutable;
use KeruStudio\WhatsAppCloudApi\Identity\User;
use KeruStudio\WhatsAppCloudApi\Responses\Payments\PaymentInfo;
use KeruStudio\WhatsAppCloudApi\Support\Data;
use KeruStudio\WhatsAppCloudApi\Support\Fingerprint;
use KeruStudio\WhatsAppCloudApi\Support\Identities;
use KeruStudio\WhatsAppCloudApi\Webhooks\Update;

/**
 * A payment through a gateway in India changed: the user paid, an attempt failed, or a
 * refund moved on. Confirm with a payment lookup before fulfilling the order, then send an
 * order status message.
 *
 * @see https://developers.facebook.com/documentation/business-messaging/whatsapp/payments/payments-in/pg#step-2--receive-webhook-about-transaction-status
 */
final readonly class PaymentUpdate implements Update
{
    public const TYPE = 'payment';

    /**
     * @param  array<string, mixed>  $raw
     */
    public function __construct(
        public string $id,
        public ?User $user,
        public PaymentInfo $payment,
        public ?DateTimeImmutable $at,
        public array $raw,
    ) {}

    /**
     * @param  array<string, mixed>  $data  a status of type `payment`
     */
    public static function from(array $data): ?self
    {
        $id = Data::string($data, 'id');

        if ($id === null || Data::string($data, 'type') !== self::TYPE) {
            return null;
        }

        return new self(
            $id,
            Identities::user(
                Identities::phone(Data::string($data, 'recipient_id')),
                Data::string($data, 'recipient_user_id'),
                Data::string($data, 'recipient_parent_user_id'),
            ),
            PaymentInfo::from(Data::object($data, 'payment'), Data::string($data, 'status')),
            Data::time($data, 'timestamp'),
            $data,
        );
    }

    public function dedupeKey(): string
    {
        return "payment:{$this->id}:".Fingerprint::of($this->raw);
    }
}
