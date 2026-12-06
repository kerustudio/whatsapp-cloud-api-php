<?php

declare(strict_types=1);

namespace KeruStudio\WhatsAppCloudApi\Resources;

use KeruStudio\WhatsAppCloudApi\Calling\CallSettings as Settings;
use KeruStudio\WhatsAppCloudApi\Contracts\Resources\CallSettingsContract;
use KeruStudio\WhatsAppCloudApi\Contracts\TransporterContract;
use KeruStudio\WhatsAppCloudApi\Support\Data;
use KeruStudio\WhatsAppCloudApi\Transporters\Payload;

final readonly class CallSettings implements CallSettingsContract
{
    public function __construct(
        private TransporterContract $transporter,
        private string $phoneNumberId,
    ) {}

    /**
     * The number's calling settings, with the SIP server's password when requested.
     */
    public function retrieve(bool $withSipPassword = false): Settings
    {
        $query = $withSipPassword ? ['include_sip_credentials' => 'true'] : [];

        return Settings::from(Data::object($this->transporter->request(Payload::get($this->phoneNumberId.'/settings', $query)), 'calling'));
    }

    /**
     * Changes the settings given. Call hours replace the ones before.
     */
    public function update(Settings $settings): void
    {
        $this->transporter->request(Payload::post($this->phoneNumberId.'/settings', ['calling' => $settings->toArray()]));
    }
}
