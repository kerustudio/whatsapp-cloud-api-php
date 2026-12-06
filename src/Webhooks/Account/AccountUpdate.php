<?php

declare(strict_types=1);

namespace KeruStudio\WhatsAppCloudApi\Webhooks\Account;

use DateTimeImmutable;
use KeruStudio\WhatsAppCloudApi\PhoneNumbers\QualityRating;
use KeruStudio\WhatsAppCloudApi\Support\Data;
use KeruStudio\WhatsAppCloudApi\Webhooks\ChangeValue;
use KeruStudio\WhatsAppCloudApi\Webhooks\Concerns\DedupesByContent;
use KeruStudio\WhatsAppCloudApi\Webhooks\Update;

/**
 * Something happened to the business account: a deletion, restriction or violation, a partner
 * sharing change, pricing or calling eligibility, and so on. Each event fills only its own
 * details, and the event stays as sent, so events Meta adds later still arrive. Events about
 * one business number name it. Ban dates are worded by Meta, such as `April 17, 2025`.
 * WhatsApp Business app disconnections say whether the `USER` or the `SYSTEM` caused them.
 *
 * @see https://developers.facebook.com/documentation/business-messaging/whatsapp/webhooks/reference/account_update
 */
final readonly class AccountUpdate implements ChangeValue, Update
{
    use DedupesByContent;

    public const FIELD = 'account_update';

    /**
     * @param  list<AccountRestriction>  $restrictions
     */
    public function __construct(
        public ?string $event,
        public ?string $phoneNumber,
        public ?string $country,
        public ?string $violationType,
        public ?string $banState,
        public ?string $bannedOn,
        public ?SharedAccount $account,
        public ?string $disconnectionReason,
        public ?string $disconnectedBy,
        public ?BusinessVerification $verification,
        public array $restrictions,
        public ?AuthenticationRates $authenticationRates,
        public ?PricingTier $pricingTier,
        public ?QualityRating $callingQuality,
        public ?QualityRating $previousCallingQuality,
        public ?string $callingTier,
        public ?string $previousCallingTier,
        public ?DateTimeImmutable $at = null,
    ) {}

    public static function from(array $value, ?DateTimeImmutable $at = null): self
    {
        $ban = Data::object($value, 'ban_info');
        $disconnection = Data::object($value, 'disconnection_info');
        $quality = Data::object($value, 'calling_quality_info');
        $tier = Data::object($value, 'calling_limit_info');

        return new self(
            Data::string($value, 'event'),
            Data::string($value, 'phone_number'),
            Data::string($value, 'country'),
            Data::string(Data::object($value, 'violation_info'), 'violation_type'),
            Data::string($ban, 'waba_ban_state'),
            Data::string($ban, 'waba_ban_date'),
            self::optional($value, 'waba_info', SharedAccount::from(...)),
            Data::string($disconnection, 'reason'),
            Data::string($disconnection, 'initiated_by'),
            self::optional($value, 'partner_client_certification_info', BusinessVerification::from(...)),
            array_map(AccountRestriction::from(...), Data::objects($value, 'restriction_info')),
            self::optional($value, 'auth_international_rate_eligibility', AuthenticationRates::from(...)),
            self::optional($value, 'volume_tier_info', PricingTier::from(...)),
            QualityRating::tryFrom(Data::string($quality, 'current_rating') ?? ''),
            QualityRating::tryFrom(Data::string($quality, 'previous_rating') ?? ''),
            Data::string($tier, 'current_limit'),
            Data::string($tier, 'previous_limit'),
            $at,
        );
    }

    /**
     * The event, when it is one this package knows.
     */
    public function type(): ?AccountEvent
    {
        return AccountEvent::tryFrom($this->event ?? '');
    }

    public function is(AccountEvent $event): bool
    {
        return $this->event === $event->value;
    }

    /**
     * @template T of object
     *
     * @param  array<string, mixed>  $value
     * @param  callable(array<string, mixed>): T  $read
     * @return T|null
     */
    private static function optional(array $value, string $key, callable $read): ?object
    {
        $data = Data::object($value, $key);

        return $data === [] ? null : $read($data);
    }
}
