<?php

declare(strict_types=1);

namespace KeruStudio\WhatsAppCloudApi\Testing;

use KeruStudio\WhatsAppCloudApi\Compliance\ComplianceInfo;
use KeruStudio\WhatsAppCloudApi\Contracts\Resources\BusinessComplianceContract;

/**
 * Keeps the compliance information in memory. It starts with none.
 */
final class BusinessComplianceFake implements BusinessComplianceContract
{
    private ?ComplianceInfo $info = null;

    public function retrieve(): ?ComplianceInfo
    {
        return $this->info;
    }

    public function update(ComplianceInfo $info): void
    {
        $this->info = $info;
    }
}
