<?php

declare(strict_types=1);

namespace KeruStudio\WhatsAppCloudApi\Responses\PhoneNumbers;

use KeruStudio\WhatsAppCloudApi\PhoneNumbers\NameStatus;
use KeruStudio\WhatsAppCloudApi\Support\Data;

/**
 * A display name submitted for review, and its review status. The status stays as sent, and
 * {@see status()} reads the known ones. Once approved, the name becomes the number's verified
 * name.
 *
 * @see https://developers.facebook.com/documentation/business-messaging/whatsapp/display-names#update-display-name-via-api
 */
final readonly class DisplayNameRequest
{
    public const FIELDS = 'new_display_name,new_name_status';

    public function __construct(
        public ?string $name,
        public ?string $statusValue,
    ) {}

    /**
     * @param  array<string, mixed>  $data
     */
    public static function from(array $data): self
    {
        return new self(Data::string($data, 'new_display_name'), Data::string($data, 'new_name_status'));
    }

    public function status(): ?NameStatus
    {
        return NameStatus::tryFrom($this->statusValue ?? '');
    }

    public function isPending(): bool
    {
        return $this->status() === NameStatus::PendingReview;
    }
}
