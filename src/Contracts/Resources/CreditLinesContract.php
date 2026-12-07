<?php

declare(strict_types=1);

namespace KeruStudio\WhatsAppCloudApi\Contracts\Resources;

use KeruStudio\WhatsAppCloudApi\Partners\InvoiceCurrency;
use KeruStudio\WhatsAppCloudApi\Responses\Page;
use KeruStudio\WhatsAppCloudApi\Responses\Partners\CreditAllocation;
use KeruStudio\WhatsAppCloudApi\Responses\Partners\CreditLine;

interface CreditLinesContract
{
    /**
     * @return Page<CreditLine>
     */
    public function list(?int $limit = null, ?string $after = null, ?string $before = null): Page;

    public function shareAndAttach(string $creditLineId, string $businessAccountId, InvoiceCurrency $currency): CreditAllocation;

    /**
     * @return list<CreditAllocation>
     */
    public function allocations(string $creditLineId, ?string $receivingBusinessId = null): array;

    public function allocation(string $allocationId): CreditAllocation;

    public function revoke(string $allocationId): void;
}
