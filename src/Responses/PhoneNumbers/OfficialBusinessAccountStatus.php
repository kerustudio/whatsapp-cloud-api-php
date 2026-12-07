<?php

declare(strict_types=1);

namespace KeruStudio\WhatsAppCloudApi\Responses\PhoneNumbers;

use KeruStudio\WhatsAppCloudApi\PhoneNumbers\OfficialBusinessStatus;
use KeruStudio\WhatsAppCloudApi\Support\Data;

/**
 * The progress of a number's Official Business Account request. The status stays as sent,
 * and {@see status()} reads the known ones.
 *
 * @see https://developers.facebook.com/documentation/business-messaging/whatsapp/official-business-accounts#getting-oba-status-via-api
 */
final readonly class OfficialBusinessAccountStatus
{
    public function __construct(
        public ?string $statusValue,
        public ?string $message = null,
    ) {}

    /**
     * @param  array<string, mixed>  $data
     */
    public static function from(array $data): self
    {
        return new self(Data::string($data, 'oba_status'), Data::string($data, 'status_message'));
    }

    public function status(): ?OfficialBusinessStatus
    {
        return OfficialBusinessStatus::tryFrom($this->statusValue ?? '');
    }

    public function isApproved(): bool
    {
        return $this->status() === OfficialBusinessStatus::Approved;
    }
}
