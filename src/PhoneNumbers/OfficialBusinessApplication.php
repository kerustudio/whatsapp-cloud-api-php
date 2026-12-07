<?php

declare(strict_types=1);

namespace KeruStudio\WhatsAppCloudApi\PhoneNumbers;

use KeruStudio\WhatsAppCloudApi\Support\Guard;

/**
 * A request for Official Business Account status, the blue checkmark beside the display name.
 * The website and primary country are required. Supporting links show the business's
 * notability, 5 to 10 of them. A rejected request can be made again after 30 days.
 *
 * @see https://developers.facebook.com/documentation/business-messaging/whatsapp/official-business-accounts
 */
final readonly class OfficialBusinessApplication
{
    public const MIN_SUPPORTING_LINKS = 5;

    public const MAX_SUPPORTING_LINKS = 10;

    /**
     * @param  list<string>  $supportingLinks
     */
    private function __construct(
        private string $website,
        private string $country,
        private ?string $language = null,
        private ?string $parentBusiness = null,
        private array $supportingLinks = [],
        private ?string $additionalInformation = null,
    ) {}

    /**
     * @param  string  $country  the business's primary country of operation
     */
    public static function make(string $website, string $country): self
    {
        return new self(Guard::url($website, 'business website URL'), Guard::filled($country, 'primary country of operation'));
    }

    public function language(string $language): self
    {
        return $this->with(language: Guard::filled($language, 'primary language'));
    }

    public function parentBusiness(string $name): self
    {
        return $this->with(parentBusiness: Guard::filled($name, 'parent business or brand'));
    }

    public function supportingLinks(string ...$links): self
    {
        Guard::count($links, self::MIN_SUPPORTING_LINKS, self::MAX_SUPPORTING_LINKS, 'supporting links');

        return $this->with(supportingLinks: array_values(array_map(
            static fn (string $link): string => Guard::url($link, 'supporting link'),
            $links,
        )));
    }

    public function additionalInformation(string $information): self
    {
        return $this->with(additionalInformation: Guard::filled($information, 'additional supporting information'));
    }

    /**
     * @return array<string, string|list<string>>
     */
    public function toArray(): array
    {
        return array_filter([
            'business_website_url' => $this->website,
            'primary_country_of_operation' => $this->country,
            'primary_language' => $this->language,
            'parent_business_or_brand' => $this->parentBusiness,
            'supporting_links' => $this->supportingLinks,
            'additional_supporting_information' => $this->additionalInformation,
        ], static fn (string|array|null $value): bool => $value !== null && $value !== []);
    }

    /**
     * @param  list<string>|null  $supportingLinks
     */
    private function with(
        ?string $language = null,
        ?string $parentBusiness = null,
        ?array $supportingLinks = null,
        ?string $additionalInformation = null,
    ): self {
        return new self(
            $this->website,
            $this->country,
            $language ?? $this->language,
            $parentBusiness ?? $this->parentBusiness,
            $supportingLinks ?? $this->supportingLinks,
            $additionalInformation ?? $this->additionalInformation,
        );
    }
}
