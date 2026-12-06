<?php

declare(strict_types=1);

namespace KeruStudio\WhatsAppCloudApi\MarketingMessages;

use KeruStudio\WhatsAppCloudApi\Exceptions\InvalidRequest;
use KeruStudio\WhatsAppCloudApi\Support\Data;
use KeruStudio\WhatsAppCloudApi\Support\Guard;
use stdClass;

/**
 * The most a marketing template's messages may cost, per 1,000 deliveries, in the smallest unit
 * of the account's currency, such as cents. Meta charges that price or lower. Country
 * multipliers raise or lower it for recipients in one country, and other countries use 1.
 *
 * @see https://developers.facebook.com/documentation/business-messaging/whatsapp/marketing-messages/pricing
 */
final readonly class MaxPrice
{
    public const BID_STRATEGY = 'LOWEST_COST_WITH_BID_CAP';

    public const MAX_AMOUNT = 2147483647;

    public const MAX_COUNTRY_MULTIPLIERS = 240;

    public const MAX_MULTIPLIER = 10;

    /**
     * @param  array<string, float>|null  $countryMultipliers
     */
    private function __construct(
        public int $perThousandDeliveries,
        public ?array $countryMultipliers = null,
    ) {}

    public static function perThousandDeliveries(int $amount): self
    {
        return new self((int) Guard::range($amount, 1, self::MAX_AMOUNT, 'max price'));
    }

    /**
     * Multipliers by ISO 3166-1 alpha-2 country code. They replace the template's current
     * multipliers rather than adding to them.
     *
     * @param  array<string, float|int>  $multipliers
     */
    public function withCountryMultipliers(array $multipliers): self
    {
        Guard::count($multipliers, 1, self::MAX_COUNTRY_MULTIPLIERS, 'country multipliers');

        $checked = [];

        foreach ($multipliers as $country => $multiplier) {
            if ($multiplier <= 0 || $multiplier > self::MAX_MULTIPLIER) {
                throw InvalidRequest::invalid("country multiplier for [{$country}]", 'must be above 0 and at most '.self::MAX_MULTIPLIER.", not {$multiplier}");
            }

            $checked[Guard::countryCode($country, 'country multiplier')] = (float) $multiplier;
        }

        return new self($this->perThousandDeliveries, $checked);
    }

    /**
     * Removes every country multiplier the template has.
     */
    public function withoutCountryMultipliers(): self
    {
        return new self($this->perThousandDeliveries, []);
    }

    /**
     * Reads an `optimization_spec`, whose country multipliers come back as a key and value list.
     *
     * @param  array<string, mixed>  $data
     */
    public static function from(array $data): ?self
    {
        $amount = Data::int($data, 'bid_amount');

        if ($amount === null) {
            return null;
        }

        $multipliers = [];

        foreach (Data::objects($data, 'bid_country_multiplier_overrides') as $override) {
            $country = Data::string($override, 'key');
            $multiplier = Data::float($override, 'value');

            if ($country !== null && $multiplier !== null) {
                $multipliers[$country] = $multiplier;
            }
        }

        return new self($amount, $multipliers);
    }

    /**
     * The `optimization_spec` object. Meta keeps the current country multipliers when none are given.
     *
     * @return array{bid_amount: int, bid_strategy: string, bid_country_multiplier_overrides?: array<string, float>|stdClass}
     */
    public function toArray(): array
    {
        $spec = ['bid_amount' => $this->perThousandDeliveries, 'bid_strategy' => self::BID_STRATEGY];

        if ($this->countryMultipliers !== null) {
            $spec['bid_country_multiplier_overrides'] = $this->countryMultipliers === [] ? new stdClass : $this->countryMultipliers;
        }

        return $spec;
    }
}
