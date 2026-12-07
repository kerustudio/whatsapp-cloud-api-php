<?php

declare(strict_types=1);

namespace KeruStudio\WhatsAppCloudApi\Responses\Partners;

use KeruStudio\WhatsAppCloudApi\Support\Data;

/**
 * A Solution Partner's line of credit, which pays for its customers' messages once shared
 * with them.
 *
 * @see https://developers.facebook.com/documentation/business-messaging/whatsapp/solution-providers/share-and-revoke-credit-lines
 */
final readonly class CreditLine
{
    public function __construct(
        public string $id,
        public ?string $legalEntityName = null,
    ) {}

    /**
     * @param  array<string, mixed>  $data
     */
    public static function from(array $data): ?self
    {
        $id = Data::id($data, 'id');

        return $id === null ? null : new self($id, Data::string($data, 'legal_entity_name'));
    }
}
