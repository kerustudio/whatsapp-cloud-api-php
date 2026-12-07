<?php

declare(strict_types=1);

namespace KeruStudio\WhatsAppCloudApi\Testing\Partners;

use KeruStudio\WhatsAppCloudApi\Contracts\Resources\CreditLinesContract;
use KeruStudio\WhatsAppCloudApi\Partners\InvoiceCurrency;
use KeruStudio\WhatsAppCloudApi\Resources\Partners\CreditLines;
use KeruStudio\WhatsAppCloudApi\Responses\Page;
use KeruStudio\WhatsAppCloudApi\Responses\Partners\BusinessReference;
use KeruStudio\WhatsAppCloudApi\Responses\Partners\CreditAllocation;
use KeruStudio\WhatsAppCloudApi\Responses\Partners\CreditLine;
use KeruStudio\WhatsAppCloudApi\Support\Guard;
use KeruStudio\WhatsAppCloudApi\Testing\FakeErrors;

/**
 * The lines of credit a test adds with {@see addCreditLine()}, and their sharing. A revoked
 * sharing stays, with the request status `DELETED`, as Meta's does.
 */
final class CreditLinesFake implements CreditLinesContract
{
    /** @var array<string, CreditLine> */
    private array $creditLines = [];

    /** @var array<string, array{creditLineId: string, allocation: CreditAllocation}> */
    private array $allocations = [];

    public function addCreditLine(string $id, string $legalEntityName): CreditLine
    {
        return $this->creditLines[$id] = new CreditLine($id, $legalEntityName);
    }

    /**
     * @return Page<CreditLine>
     */
    public function list(?int $limit = null, ?string $after = null, ?string $before = null): Page
    {
        Guard::range($limit, 1, CreditLines::MAX_PER_PAGE, 'page size');

        return new Page(array_values($this->creditLines), null, null, false);
    }

    /**
     * Shares the line with a business named after the account, `fake-business-<account ID>`.
     */
    public function shareAndAttach(string $creditLineId, string $businessAccountId, InvoiceCurrency $currency): CreditAllocation
    {
        $this->find($creditLineId);

        $id = sprintf('6%014d', count($this->allocations) + 1);
        $business = new BusinessReference('fake-business-'.Guard::filled($businessAccountId, 'business account ID'));
        $allocation = new CreditAllocation($id, $businessAccountId, $business, 'ACTIVE');

        $this->allocations[$id] = ['creditLineId' => $creditLineId, 'allocation' => $allocation];

        return $allocation;
    }

    /**
     * @return list<CreditAllocation>
     */
    public function allocations(string $creditLineId, ?string $receivingBusinessId = null): array
    {
        $this->find($creditLineId);

        $allocations = array_filter(
            $this->allocations,
            static fn (array $shared): bool => $shared['creditLineId'] === $creditLineId
                && ($receivingBusinessId === null || $shared['allocation']->receivingBusiness?->id === $receivingBusinessId),
        );

        return array_values(array_map(static fn (array $shared): CreditAllocation => $shared['allocation'], $allocations));
    }

    public function allocation(string $allocationId): CreditAllocation
    {
        return ($this->allocations[Guard::filled($allocationId, 'allocation configuration ID')] ?? throw FakeErrors::unknownObject($allocationId))['allocation'];
    }

    public function revoke(string $allocationId): void
    {
        $allocation = $this->allocation($allocationId);

        $this->allocations[$allocationId]['allocation'] = new CreditAllocation($allocation->id, $allocation->businessAccountId, $allocation->receivingBusiness, 'DELETED');
    }

    private function find(string $creditLineId): CreditLine
    {
        return $this->creditLines[Guard::filled($creditLineId, 'credit line ID')] ?? throw FakeErrors::unknownObject($creditLineId);
    }
}
