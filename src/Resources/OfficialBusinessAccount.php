<?php

declare(strict_types=1);

namespace KeruStudio\WhatsAppCloudApi\Resources;

use KeruStudio\WhatsAppCloudApi\Contracts\Resources\OfficialBusinessAccountContract;
use KeruStudio\WhatsAppCloudApi\Contracts\TransporterContract;
use KeruStudio\WhatsAppCloudApi\PhoneNumbers\OfficialBusinessApplication;
use KeruStudio\WhatsAppCloudApi\Responses\PhoneNumbers\OfficialBusinessAccountStatus;
use KeruStudio\WhatsAppCloudApi\Responses\PhoneNumbers\OfficialBusinessApplicationResult;
use KeruStudio\WhatsAppCloudApi\Support\Data;
use KeruStudio\WhatsAppCloudApi\Transporters\Payload;

/**
 * The business phone number's Official Business Account status. Meta grants it to numbers of
 * verified businesses that have been on the platform for 30 days, with two-step verification
 * and an approved display name.
 *
 * @see https://developers.facebook.com/documentation/business-messaging/whatsapp/official-business-accounts
 */
final readonly class OfficialBusinessAccount implements OfficialBusinessAccountContract
{
    public function __construct(
        private TransporterContract $transporter,
        private string $phoneNumberId,
    ) {}

    public function status(): OfficialBusinessAccountStatus
    {
        $data = $this->transporter->request(Payload::get($this->phoneNumberId, ['fields' => 'official_business_account']));

        return OfficialBusinessAccountStatus::from(Data::object($data, 'official_business_account'));
    }

    public function apply(OfficialBusinessApplication $application): OfficialBusinessApplicationResult
    {
        return OfficialBusinessApplicationResult::from($this->transporter->request(
            Payload::post($this->phoneNumberId.'/official_business_account', $application->toArray()),
        ));
    }
}
