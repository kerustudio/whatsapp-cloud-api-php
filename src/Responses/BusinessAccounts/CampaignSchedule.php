<?php

declare(strict_types=1);

namespace KeruStudio\WhatsAppCloudApi\Responses\BusinessAccounts;

use DateTimeImmutable;
use KeruStudio\WhatsAppCloudApi\BusinessAccounts\CampaignScheduleStatus;
use KeruStudio\WhatsAppCloudApi\Support\Data;

/**
 * A template campaign scheduled for delivery, and its status. The status stays as sent, and
 * {@see status()} reads the known ones.
 *
 * @see https://developers.facebook.com/documentation/business-messaging/whatsapp/reference/whatsapp-business-account/schedules-api
 */
final readonly class CampaignSchedule
{
    public const FIELDS = 'id,name,description,delivery_time,status';

    public function __construct(
        public string $id,
        public ?string $name,
        public ?string $description,
        public ?DateTimeImmutable $deliveryTime,
        public ?string $statusValue,
    ) {}

    /**
     * @param  array<string, mixed>  $data
     */
    public static function from(array $data): ?self
    {
        $id = Data::id($data, 'id');

        if ($id === null) {
            return null;
        }

        return new self(
            $id,
            Data::string($data, 'name'),
            Data::string($data, 'description'),
            Data::time($data, 'delivery_time'),
            Data::string($data, 'status'),
        );
    }

    public function status(): ?CampaignScheduleStatus
    {
        return CampaignScheduleStatus::tryFrom($this->statusValue ?? '');
    }
}
