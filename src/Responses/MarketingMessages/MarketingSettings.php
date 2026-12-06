<?php

declare(strict_types=1);

namespace KeruStudio\WhatsAppCloudApi\Responses\MarketingMessages;

use KeruStudio\WhatsAppCloudApi\Support\Data;

/**
 * A WhatsApp Business Account's Marketing Messages API onboarding status, whether Cloud API
 * refuses its marketing templates, and its automatic creative optimizations.
 *
 * @see https://developers.facebook.com/documentation/business-messaging/whatsapp/marketing-messages/onboarding#check-waba-onboarding-status-and-eligibility
 */
final readonly class MarketingSettings
{
    public const FIELDS = 'marketing_messages_onboarding_status,disable_marketing_messages_on_cloud_api,degrees_of_freedom_spec';

    public const ELIGIBLE = 'ELIGIBLE';

    public const ONBOARDED = 'ONBOARDED';

    public function __construct(
        public ?string $onboardingStatus,
        public bool $disabledOnCloudApi,
        public CreativeFeatureEnrolment $creativeFeatures,
    ) {}

    /**
     * @param  array<string, mixed>  $data
     */
    public static function from(array $data): self
    {
        return new self(
            Data::string($data, 'marketing_messages_onboarding_status'),
            Data::bool($data, 'disable_marketing_messages_on_cloud_api'),
            CreativeFeatureEnrolment::from(Data::object($data, 'degrees_of_freedom_spec')),
        );
    }

    public function isOnboarded(): bool
    {
        return $this->onboardingStatus === self::ONBOARDED;
    }

    public function isEligible(): bool
    {
        return $this->onboardingStatus === self::ELIGIBLE;
    }
}
