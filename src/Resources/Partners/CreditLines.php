<?php

declare(strict_types=1);

namespace KeruStudio\WhatsAppCloudApi\Resources\Partners;

use KeruStudio\WhatsAppCloudApi\Contracts\Resources\CreditLinesContract;
use KeruStudio\WhatsAppCloudApi\Contracts\TransporterContract;
use KeruStudio\WhatsAppCloudApi\Exceptions\UnexpectedResponse;
use KeruStudio\WhatsAppCloudApi\Partners\InvoiceCurrency;
use KeruStudio\WhatsAppCloudApi\Responses\Page;
use KeruStudio\WhatsAppCloudApi\Responses\Partners\CreditAllocation;
use KeruStudio\WhatsAppCloudApi\Responses\Partners\CreditLine;
use KeruStudio\WhatsAppCloudApi\Support\Data;
use KeruStudio\WhatsAppCloudApi\Support\Guard;
use KeruStudio\WhatsAppCloudApi\Transporters\Payload;

/**
 * A Solution Partner's lines of credit, shared with customers to pay for their messages.
 * Customers are invoiced in one of Meta's {@see InvoiceCurrency} values, and a business
 * account's currency is fixed once a line is attached to it. Revoking a sharing covers every
 * business account the customer's business shared with the partner.
 *
 * @see https://developers.facebook.com/documentation/business-messaging/whatsapp/solution-providers/share-and-revoke-credit-lines
 */
final readonly class CreditLines implements CreditLinesContract
{
    public const MAX_PER_PAGE = 100;

    public function __construct(
        private TransporterContract $transporter,
        private string $businessId,
    ) {}

    /**
     * @return Page<CreditLine>
     */
    public function list(?int $limit = null, ?string $after = null, ?string $before = null): Page
    {
        Guard::range($limit, 1, self::MAX_PER_PAGE, 'page size');

        $data = $this->transporter->request(Payload::get($this->businessId.'/extendedcredits', [
            'fields' => 'id,legal_entity_name',
            ...Page::query($limit, $after, $before),
        ]));

        return Page::from($data, Data::objects($data, 'data'), CreditLine::from(...));
    }

    /**
     * Shares a line of credit with a customer and attaches it to their business account.
     */
    public function shareAndAttach(string $creditLineId, string $businessAccountId, InvoiceCurrency $currency): CreditAllocation
    {
        $data = $this->transporter->request(Payload::post(Guard::filled($creditLineId, 'credit line ID').'/whatsapp_credit_sharing_and_attach', query: [
            'waba_currency' => $currency->value,
            'waba_id' => Guard::filled($businessAccountId, 'business account ID'),
        ]));

        return CreditAllocation::from($data) ?? throw UnexpectedResponse::missing('allocation configuration ID', $data);
    }

    /**
     * Where a line of credit is shared, optionally with one receiving business only.
     *
     * @return list<CreditAllocation>
     */
    public function allocations(string $creditLineId, ?string $receivingBusinessId = null): array
    {
        $data = $this->transporter->request(Payload::get(Guard::filled($creditLineId, 'credit line ID').'/owning_credit_allocation_configs', array_filter([
            'fields' => CreditAllocation::FIELDS,
            'receiving_business_id' => $receivingBusinessId,
        ], static fn (?string $value): bool => $value !== null)));

        return array_values(array_filter(array_map(CreditAllocation::from(...), Data::objects($data, 'data'))));
    }

    public function allocation(string $allocationId): CreditAllocation
    {
        $data = $this->transporter->request(Payload::get(Guard::filled($allocationId, 'allocation configuration ID'), ['fields' => CreditAllocation::FIELDS]));

        return CreditAllocation::from($data) ?? throw UnexpectedResponse::missing('allocation configuration ID', $data);
    }

    public function revoke(string $allocationId): void
    {
        $this->transporter->request(Payload::delete(Guard::filled($allocationId, 'allocation configuration ID')));
    }
}
