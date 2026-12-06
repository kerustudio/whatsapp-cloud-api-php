<?php

declare(strict_types=1);

namespace KeruStudio\WhatsAppCloudApi\Testing;

use KeruStudio\WhatsAppCloudApi\Contracts\Resources\MarketingMessagesContract;
use KeruStudio\WhatsAppCloudApi\Exceptions\GraphException;
use KeruStudio\WhatsAppCloudApi\Exceptions\InvalidRequest;
use KeruStudio\WhatsAppCloudApi\MarketingMessages\CreativeFeatures;
use KeruStudio\WhatsAppCloudApi\MarketingMessages\MarketingMessage;
use KeruStudio\WhatsAppCloudApi\MarketingMessages\ProductPolicy;
use KeruStudio\WhatsAppCloudApi\MarketingMessages\ReachWindow;
use KeruStudio\WhatsAppCloudApi\Messages\Template;
use KeruStudio\WhatsAppCloudApi\Responses\MarketingMessages\CreativeFeatureEnrolment;
use KeruStudio\WhatsAppCloudApi\Responses\MarketingMessages\MarketingSettings;
use KeruStudio\WhatsAppCloudApi\Responses\MarketingMessages\ReachEstimate;
use KeruStudio\WhatsAppCloudApi\Responses\Messages\SendResponse;
use KeruStudio\WhatsAppCloudApi\Support\Guard;
use Throwable;

/**
 * Records marketing messages instead of sending them, for an account already onboarded to the
 * Marketing Messages API. Messages and options are still checked as the real client checks them.
 */
final class MarketingMessagesFake implements MarketingMessagesContract
{
    private readonly MessagesFake $messages;

    /** @var list<MarketingMessage> */
    private array $sent = [];

    private string $onboardingStatus = MarketingSettings::ONBOARDED;

    private bool $disabledOnCloudApi = false;

    /** @var array<string, bool> */
    private array $creativeFeatures = [];

    private ?ReachEstimate $reachEstimate = null;

    /** @var list<Throwable> */
    private array $failures = [];

    public function __construct()
    {
        $this->messages = new MessagesFake;
    }

    public function send(Template $message, ?ProductPolicy $policy = null, ?bool $activitySharing = null, ?float $bidMultiplier = null): SendResponse
    {
        $marketingMessage = new MarketingMessage($message, $policy, $activitySharing, $bidMultiplier);
        $marketingMessage->toArray();
        $this->failIfAsked();

        $response = $this->messages->send($message);
        $this->sent[] = $marketingMessage;

        return $response;
    }

    public function settings(): MarketingSettings
    {
        $this->failIfAsked();

        return new MarketingSettings($this->onboardingStatus, $this->disabledOnCloudApi, new CreativeFeatureEnrolment($this->creativeFeatures));
    }

    public function disableOnCloudApi(): void
    {
        $this->failIfAsked();
        $this->disabledOnCloudApi = true;
    }

    public function enableOnCloudApi(): void
    {
        $this->failIfAsked();
        $this->disabledOnCloudApi = false;
    }

    public function updateCreativeFeatures(CreativeFeatures $features): void
    {
        $spec = $features->toArray()['creative_features_spec'];
        $this->failIfAsked();

        foreach ($spec as $feature => $enrolment) {
            $this->creativeFeatures[$feature] = $enrolment['enroll_status'] === 'OPT_IN';
        }
    }

    /**
     * Returns the estimate set with {@see setReachEstimate()}, or one without estimates.
     *
     * @param  list<string>  $countries
     */
    public function estimateReach(array $countries, ReachWindow $window = ReachWindow::Week): ReachEstimate
    {
        if ($countries === []) {
            throw InvalidRequest::empty('reach estimate countries');
        }

        foreach ($countries as $country) {
            Guard::countryCode($country, 'reach estimate country');
        }

        $this->failIfAsked();

        return $this->reachEstimate ?? new ReachEstimate(null, []);
    }

    public function setOnboardingStatus(string $status): void
    {
        $this->onboardingStatus = $status;
    }

    public function setReachEstimate(ReachEstimate $estimate): void
    {
        $this->reachEstimate = $estimate;
    }

    /**
     * Makes the next request throw, such as a {@see GraphException}.
     */
    public function failWith(Throwable $failure): void
    {
        $this->failures[] = $failure;
    }

    /**
     * @return list<MarketingMessage>
     */
    public function sent(): array
    {
        return $this->sent;
    }

    private function failIfAsked(): void
    {
        if ($this->failures !== []) {
            throw array_shift($this->failures);
        }
    }
}
