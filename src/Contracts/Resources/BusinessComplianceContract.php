<?php

declare(strict_types=1);

namespace KeruStudio\WhatsAppCloudApi\Contracts\Resources;

use KeruStudio\WhatsAppCloudApi\Compliance\ComplianceInfo;

interface BusinessComplianceContract
{
    public function retrieve(): ?ComplianceInfo;

    public function update(ComplianceInfo $info): void;
}
