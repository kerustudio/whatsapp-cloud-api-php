<?php

declare(strict_types=1);

namespace KeruStudio\WhatsAppCloudApi\Responses\PhoneNumbers;

use KeruStudio\WhatsAppCloudApi\Support\Data;

/**
 * Meta's answer to an Official Business Account request: whether it was taken, the request's
 * status, and an ID to track it by.
 *
 * @see https://developers.facebook.com/documentation/business-messaging/whatsapp/reference/whatsapp-business-phone-number/whatsapp-business-account-official-business-account-status-api
 */
final readonly class OfficialBusinessApplicationResult
{
    public function __construct(
        public bool $success,
        public ?string $message,
        public OfficialBusinessAccountStatus $status,
        public ?string $trackingId,
    ) {}

    /**
     * @param  array<string, mixed>  $data
     */
    public static function from(array $data): self
    {
        return new self(
            Data::bool($data, 'success'),
            Data::string($data, 'message'),
            OfficialBusinessAccountStatus::from(Data::object($data, 'updated_status')),
            Data::string($data, 'tracking_id'),
        );
    }
}
