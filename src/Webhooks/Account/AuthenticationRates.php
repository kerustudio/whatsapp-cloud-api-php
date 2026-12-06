<?php

declare(strict_types=1);

namespace KeruStudio\WhatsAppCloudApi\Webhooks\Account;

use DateTimeImmutable;
use KeruStudio\WhatsAppCloudApi\Support\Data;

/**
 * When authentication-international rates start for the account, and the later start in each
 * exception country, by country code.
 *
 * @see https://developers.facebook.com/documentation/business-messaging/whatsapp/pricing/authentication-international-rates
 */
final readonly class AuthenticationRates
{
    /**
     * @param  array<string, DateTimeImmutable>  $exceptions
     */
    public function __construct(
        public ?DateTimeImmutable $startsAt,
        public array $exceptions,
    ) {}

    /**
     * @param  array<string, mixed>  $data
     */
    public static function from(array $data): self
    {
        $exceptions = [];

        foreach (Data::objects($data, 'exception_countries') as $exception) {
            $country = Data::string($exception, 'country_code');
            $startsAt = Data::time($exception, 'start_time');

            if ($country !== null && $startsAt instanceof DateTimeImmutable) {
                $exceptions[$country] = $startsAt;
            }
        }

        return new self(Data::time($data, 'start_time'), $exceptions);
    }

    public function startsAtIn(string $country): ?DateTimeImmutable
    {
        return $this->exceptions[$country] ?? $this->startsAt;
    }
}
