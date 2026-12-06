<?php

declare(strict_types=1);

use KeruStudio\WhatsAppCloudApi\Partners\SolutionStatus;
use KeruStudio\WhatsAppCloudApi\PhoneNumbers\QualityRating;
use KeruStudio\WhatsAppCloudApi\Webhooks\Account\AccountEvent;
use KeruStudio\WhatsAppCloudApi\Webhooks\Account\AccountUpdate;
use KeruStudio\WhatsAppCloudApi\Webhooks\Account\BusinessCapabilityUpdate;
use KeruStudio\WhatsAppCloudApi\Webhooks\Account\SecurityEvent;

function accountUpdate(string $fixture): AccountUpdate
{
    return parsedWebhook($fixture)->accountUpdates()[0];
}

it('reads every account update event Meta documents', function (string $fixture, AccountEvent $event): void {
    $update = accountUpdate($fixture);

    expect($update->type())->toBe($event)
        ->and($update->is($event))->toBeTrue()
        ->and($update->at)->not->toBeNull();
})->with([
    ['account-update', AccountEvent::AccountDeleted],
    ['account-update-account-offboarded', AccountEvent::AccountOffboarded],
    ['account-update-account-reconnected', AccountEvent::AccountReconnected],
    ['account-update-account-restriction', AccountEvent::AccountRestricted],
    ['account-update-account-violation', AccountEvent::AccountViolation],
    ['account-update-ad-account-linked', AccountEvent::AdAccountLinked],
    ['account-update-auth-intl-price-eligibility-update', AccountEvent::AuthenticationRatesEligible],
    ['account-update-business-primary-location-country-update', AccountEvent::PrimaryLocationSet],
    ['account-update-calling-quality-update', AccountEvent::CallingQualityUpdated],
    ['account-update-calling-tier-update', AccountEvent::CallingTierUpdated],
    ['account-update-disabled-update', AccountEvent::BanUpdated],
    ['account-update-mm-lite-terms-signed', AccountEvent::MarketingMessagesTermsSigned],
    ['account-update-partner-added', AccountEvent::PartnerAdded],
    ['account-update-partner-app-installed', AccountEvent::PartnerAppInstalled],
    ['account-update-partner-app-uninstalled', AccountEvent::PartnerAppUninstalled],
    ['account-update-partner-client-certification-status-update', AccountEvent::PartnerVerificationUpdated],
    ['account-update-partner-removed', AccountEvent::PartnerRemoved],
    ['account-update-volume-based-pricing-tier-update', AccountEvent::PricingTierUpdated],
]);

it('keeps events Meta adds later as sent', function (): void {
    $update = AccountUpdate::from(['event' => 'SOMETHING_NEW']);

    expect($update->event)->toBe('SOMETHING_NEW')
        ->and($update->type())->toBeNull()
        ->and($update->account)->toBeNull()
        ->and($update->restrictions)->toBe([]);
});

it('reads restrictions, violations and bans', function (): void {
    $restricted = accountUpdate('account-update-account-restriction');
    $disabled = accountUpdate('account-update-disabled-update');

    expect($restricted->restrictions)->toHaveCount(2)
        ->and($restricted->restrictions[0]->type)->toBe('RESTRICTED_BIZ_INITIATED_MESSAGING')
        ->and($restricted->restrictions[0]->expiresAt?->getTimestamp())->toBe(1641330498)
        ->and(accountUpdate('account-update-account-violation')->violationType)->toBe('ADULT')
        ->and($disabled->banState)->toBe('REINSTATE')
        ->and($disabled->bannedOn)->toBe('April 17, 2025');
});

it('reads the shared account of partner events, with the solution\'s partners', function (): void {
    $installed = accountUpdate('account-update-partner-app-installed')->account;
    $removed = accountUpdate('account-update-partner-removed-with-disconnection');

    expect($installed?->businessAccountId)->toBe('1191624265890717')
        ->and($installed?->ownerBusinessId)->toBe('2329417887457253')
        ->and($installed?->partnerAppId)->toBe('5731794616896507')
        ->and($installed?->solutionId)->toBe('1715120619246906')
        ->and($installed?->solutionPartnerBusinessIds)->toBe(['2949482758682047', '520744086200222'])
        ->and(accountUpdate('account-update-ad-account-linked')->account?->adAccountId)->toBe('980198427534243')
        ->and($removed->disconnectionReason)->toBe('PRIMARY_INACTIVITY')
        ->and($removed->disconnectedBy)->toBe('SYSTEM')
        ->and(accountUpdate('account-update-partner-removed')->disconnectionReason)->toBeNull();
});

it('reads partner-led business verification, leaving out Meta\'s placeholder reason', function (): void {
    $approved = accountUpdate('account-update-partner-client-certification-status-update')->verification;
    $failed = AccountUpdate::from(['partner_client_certification_info' => ['status' => 'FAILED', 'rejection_reasons' => ['LEGAL_NAME_NOT_FOUND_IN_DOCUMENTS']]])->verification;

    expect($approved?->clientBusinessId)->toBe('2729063490586005')
        ->and($approved?->isApproved())->toBeTrue()
        ->and($approved?->rejectionReasons)->toBe([])
        ->and($failed?->isApproved())->toBeFalse()
        ->and($failed?->rejectionReasons)->toBe(['LEGAL_NAME_NOT_FOUND_IN_DOCUMENTS']);
});

it('reads pricing eligibility and tiers', function (): void {
    $rates = accountUpdate('account-update-auth-intl-price-eligibility-update')->authenticationRates;
    $tier = accountUpdate('account-update-volume-based-pricing-tier-update')->pricingTier;

    expect($rates?->startsAt?->getTimestamp())->toBe(1748780624)
        ->and($rates?->startsAtIn('ID')?->getTimestamp())->toBe(1751347424)
        ->and($rates?->startsAtIn('BR'))->toBe($rates?->startsAt)
        ->and($tier?->pricingCategory)->toBe('UTILITY')
        ->and($tier?->region)->toBe('India')
        ->and($tier?->tier)->toBe('25000001:50000000')
        ->and($tier?->effectiveMonth)->toBe('2025-11')
        ->and(accountUpdate('account-update-business-primary-location-country-update')->country)->toBe('IN');
});

it('reads calling tier and quality changes for a business number', function (): void {
    $tier = accountUpdate('account-update-calling-tier-update');
    $quality = accountUpdate('account-update-calling-quality-update');

    expect($tier->phoneNumber)->toBe('15550783881')
        ->and($tier->callingTier)->toBe('CALLING_TIER_15K')
        ->and($tier->previousCallingTier)->toBe('CALLING_TIER_1K')
        ->and($quality->callingQuality)->toBe(QualityRating::Red)
        ->and($quality->previousCallingQuality)->toBe(QualityRating::Yellow);
});

it('reads account alerts', function (): void {
    $alert = parsedWebhook('account-alerts')->accountAlerts()[0];

    expect($alert->type)->toBe('INCREASED_CAPABILITIES_ELIGIBILITY_DEFERRED')
        ->and($alert->severity)->toBe('WARNING')
        ->and($alert->isCritical())->toBeFalse()
        ->and($alert->status)->toBe('ACTIVE')
        ->and($alert->description)->toStartWith('Limits cannot be increased')
        ->and($alert->entityType)->toBe('BUSINESS')
        ->and($alert->entityId)->toBe('506914307656634');
});

it('reads account review decisions', function (): void {
    expect(parsedWebhook('account-review-update')->accountReviewUpdates()[0]->isApproved())->toBeTrue();
});

it('reads business limits as Meta sends them, tier or number', function (): void {
    $sample = parsedWebhook('business-capability-update')->businessCapabilityUpdates()[0];
    $tiered = BusinessCapabilityUpdate::from(['max_daily_conversations_per_business' => 'TIER_10K', 'max_phone_numbers_per_business' => 250]);

    expect($sample->messagingLimit)->toBe('2000')
        ->and($sample->maxPhoneNumbersPerAccount)->toBe(25)
        ->and($sample->maxPhoneNumbersPerBusiness)->toBeNull()
        ->and($tiered->messagingLimit)->toBe('TIER_10K')
        ->and($tiered->maxPhoneNumbersPerBusiness)->toBe(250);
});

it('reads two-step verification changes', function (): void {
    $update = parsedWebhook('security')->securityUpdates()[0];

    expect($update->type())->toBe(SecurityEvent::PinResetRequested)
        ->and($update->displayPhoneNumber)->toBe('15550783881')
        ->and($update->requester)->toBe('61555822107539');
});

it('reads multi-partner solution changes', function (): void {
    $update = parsedWebhook('partner-solutions')->partnerSolutionUpdates()[0];

    expect($update->event)->toBe('SOLUTION_CREATED')
        ->and($update->solutionId)->toBe('774485461512159')
        ->and($update->status())->toBe(SolutionStatus::Initiated);
});
