<?php

declare(strict_types=1);

namespace KeruStudio\WhatsAppCloudApi\Responses\Partners;

use KeruStudio\WhatsAppCloudApi\Support\Data;

/**
 * A line of credit shared with a customer's business, Meta's allocation configuration. It
 * names the business account it is attached to, or the receiving business and the sharing's
 * status, such as `DELETED` once revoked.
 *
 * @see https://developers.facebook.com/documentation/business-messaging/whatsapp/solution-providers/share-and-revoke-credit-lines
 */
final readonly class CreditAllocation
{
    public const FIELDS = 'id,receiving_business,request_status';

    public function __construct(
        public string $id,
        public ?string $businessAccountId = null,
        public ?BusinessReference $receivingBusiness = null,
        public ?string $requestStatus = null,
    ) {}

    /**
     * @param  array<string, mixed>  $data
     */
    public static function from(array $data): ?self
    {
        $id = Data::id($data, 'allocation_config_id') ?? Data::id($data, 'id');

        if ($id === null) {
            return null;
        }

        return new self(
            $id,
            Data::id($data, 'waba_id'),
            BusinessReference::from(Data::object($data, 'receiving_business')),
            Data::string($data, 'request_status'),
        );
    }
}
