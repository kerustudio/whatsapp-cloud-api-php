<?php

declare(strict_types=1);

namespace KeruStudio\WhatsAppCloudApi\Webhooks\Account;

use KeruStudio\WhatsAppCloudApi\Support\Data;

/**
 * The business account a partner, ad account or terms event is about. Customers onboarded
 * through a multi-partner solution also name the solution and its partners' portfolios.
 */
final readonly class SharedAccount
{
    /**
     * @param  list<string>  $solutionPartnerBusinessIds
     */
    public function __construct(
        public ?string $businessAccountId,
        public ?string $ownerBusinessId,
        public ?string $adAccountId,
        public ?string $partnerAppId,
        public ?string $solutionId,
        public array $solutionPartnerBusinessIds,
    ) {}

    /**
     * @param  array<string, mixed>  $data
     */
    public static function from(array $data): self
    {
        return new self(
            Data::id($data, 'waba_id'),
            Data::id($data, 'owner_business_id'),
            Data::id($data, 'ad_account_linked'),
            Data::id($data, 'partner_app_id'),
            Data::id($data, 'solution_id'),
            Data::strings($data, 'solution_partner_business_ids'),
        );
    }
}
