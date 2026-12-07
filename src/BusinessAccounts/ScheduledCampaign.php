<?php

declare(strict_types=1);

namespace KeruStudio\WhatsAppCloudApi\BusinessAccounts;

use DateTimeImmutable;
use DateTimeInterface;
use KeruStudio\WhatsAppCloudApi\Support\Guard;

/**
 * A template campaign to deliver to an audience at a set time, from one of the account's
 * business phone numbers.
 *
 * @see https://developers.facebook.com/documentation/business-messaging/whatsapp/reference/whatsapp-business-account/schedules-api
 */
final readonly class ScheduledCampaign
{
    public DateTimeImmutable $deliveryTime;

    /**
     * @param  string  $phoneNumberId  the business phone number that sends it, Meta's `waba_cs_id`
     */
    public function __construct(
        public string $name,
        public string $description,
        public string $templateId,
        public string $audienceId,
        public string $phoneNumberId,
        DateTimeInterface $deliveryTime,
    ) {
        Guard::filled($name, 'schedule name');
        Guard::filled($description, 'schedule description');
        Guard::filled($templateId, 'template ID');
        Guard::filled($audienceId, 'audience ID');
        Guard::filled($phoneNumberId, 'phone number ID');

        $this->deliveryTime = DateTimeImmutable::createFromInterface($deliveryTime);
    }

    /**
     * @return array<string, int|string>
     */
    public function toArray(): array
    {
        return [
            'name' => $this->name,
            'description' => $this->description,
            'hsm_id' => $this->templateId,
            'audience_id' => $this->audienceId,
            'waba_cs_id' => $this->phoneNumberId,
            'delivery_time' => $this->deliveryTime->getTimestamp(),
        ];
    }
}
