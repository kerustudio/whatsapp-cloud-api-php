<?php

declare(strict_types=1);

namespace KeruStudio\WhatsAppCloudApi\Contracts\Resources;

use KeruStudio\WhatsAppCloudApi\Responses\Partners\MigrationIntent;

interface MigrationsContract
{
    public function toSolution(string $businessAccountId, string $solutionId): string;

    public function toApp(string $businessAccountId): string;

    public function retrieve(string $intentId): MigrationIntent;
}
