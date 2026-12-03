<?php

declare(strict_types=1);

namespace KeruStudio\WhatsAppCloudApi\Resources;

use KeruStudio\WhatsAppCloudApi\Contracts\Resources\BusinessProfileContract;
use KeruStudio\WhatsAppCloudApi\Contracts\TransporterContract;
use KeruStudio\WhatsAppCloudApi\PhoneNumbers\BusinessProfileUpdate;
use KeruStudio\WhatsAppCloudApi\Responses\PhoneNumbers\BusinessProfileInfo;
use KeruStudio\WhatsAppCloudApi\Support\Data;
use KeruStudio\WhatsAppCloudApi\Transporters\Payload;

/**
 * The business profile of the client's phone number.
 *
 * @see https://developers.facebook.com/documentation/business-messaging/whatsapp/business-phone-numbers/business-profiles
 */
final readonly class BusinessProfile implements BusinessProfileContract
{
    public function __construct(
        private TransporterContract $transporter,
        private string $phoneNumberId,
    ) {}

    public function retrieve(): BusinessProfileInfo
    {
        $data = $this->transporter->request(Payload::get($this->path(), ['fields' => BusinessProfileInfo::FIELDS]));

        return BusinessProfileInfo::from(Data::objects($data, 'data')[0] ?? []);
    }

    public function update(BusinessProfileUpdate $changes): void
    {
        $this->transporter->request(Payload::post($this->path(), $changes->toArray()));
    }

    private function path(): string
    {
        return $this->phoneNumberId.'/whatsapp_business_profile';
    }
}
