<?php

declare(strict_types=1);

namespace KeruStudio\WhatsAppCloudApi\Resources;

use KeruStudio\WhatsAppCloudApi\Compliance\ComplianceInfo;
use KeruStudio\WhatsAppCloudApi\Contracts\Resources\BusinessComplianceContract;
use KeruStudio\WhatsAppCloudApi\Contracts\TransporterContract;
use KeruStudio\WhatsAppCloudApi\Support\Data;
use KeruStudio\WhatsAppCloudApi\Transporters\Payload;

/**
 * The business phone number's compliance information for India, shown to customers in the
 * business's profile. Null means none has been given.
 *
 * @see https://developers.facebook.com/documentation/business-messaging/whatsapp/reference/whatsapp-business-phone-number/business-compliance-information-api
 */
final readonly class BusinessCompliance implements BusinessComplianceContract
{
    public function __construct(
        private TransporterContract $transporter,
        private string $phoneNumberId,
    ) {}

    public function retrieve(): ?ComplianceInfo
    {
        $data = $this->transporter->request(Payload::get($this->path()));

        return ComplianceInfo::from(Data::objects($data, 'data')[0] ?? []);
    }

    public function update(ComplianceInfo $info): void
    {
        $this->transporter->request(Payload::post($this->path(), $info->toArray()));
    }

    private function path(): string
    {
        return $this->phoneNumberId.'/business_compliance_info';
    }
}
