<?php

declare(strict_types=1);

namespace KeruStudio\WhatsAppCloudApi\Contracts\Resources;

use KeruStudio\WhatsAppCloudApi\Calling\CallSettings;

interface CallSettingsContract
{
    public function retrieve(bool $withSipPassword = false): CallSettings;

    public function update(CallSettings $settings): void;
}
