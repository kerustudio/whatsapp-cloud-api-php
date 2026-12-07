<?php

declare(strict_types=1);

namespace KeruStudio\WhatsAppCloudApi\Testing;

use KeruStudio\WhatsAppCloudApi\BusinessAccounts\CampaignScheduleStatus;
use KeruStudio\WhatsAppCloudApi\BusinessAccounts\ReviewStatus;
use KeruStudio\WhatsAppCloudApi\BusinessAccounts\ScheduledCampaign;
use KeruStudio\WhatsAppCloudApi\BusinessAccounts\VerificationStatus;
use KeruStudio\WhatsAppCloudApi\Contracts\Resources\BusinessAccountContract;
use KeruStudio\WhatsAppCloudApi\Exceptions\InvalidRequest;
use KeruStudio\WhatsAppCloudApi\Resources\BusinessAccount;
use KeruStudio\WhatsAppCloudApi\Responses\BusinessAccounts\Activity;
use KeruStudio\WhatsAppCloudApi\Responses\BusinessAccounts\BusinessAccountInfo;
use KeruStudio\WhatsAppCloudApi\Responses\BusinessAccounts\CampaignSchedule;
use KeruStudio\WhatsAppCloudApi\Responses\Page;
use KeruStudio\WhatsAppCloudApi\Support\Guard;

/**
 * An approved, verified business account kept in memory. Its activity history is what a test
 * gives {@see withActivities()}, and scheduled campaigns stay scheduled.
 */
final class BusinessAccountFake implements BusinessAccountContract
{
    private readonly WebhookSubscriptionsFake $subscriptions;

    private string $name = 'Fake Business Account';

    private string $timezoneId = '1';

    /** @var list<Activity> */
    private array $activities = [];

    /** @var list<CampaignSchedule> */
    private array $schedules = [];

    public function __construct(private readonly string $businessAccountId = 'fake-business-account')
    {
        $this->subscriptions = new WebhookSubscriptionsFake;
    }

    public function retrieve(): BusinessAccountInfo
    {
        return new BusinessAccountInfo(
            $this->businessAccountId,
            $this->name,
            'ACTIVE',
            'USD',
            'US',
            $this->timezoneId,
            'fake_template_namespace',
            ReviewStatus::Approved->value,
            VerificationStatus::Verified->value,
            'SELF',
            null,
        );
    }

    public function update(?string $name = null, ?string $timezoneId = null): void
    {
        if ($name === null && $timezoneId === null) {
            throw InvalidRequest::invalid('business account update', 'changes nothing');
        }

        $this->name = $name === null ? $this->name : Guard::filled($name, 'business account name');
        $this->timezoneId = $timezoneId === null ? $this->timezoneId : Guard::filled($timezoneId, 'time zone ID');
    }

    public function subscriptions(): WebhookSubscriptionsFake
    {
        return $this->subscriptions;
    }

    /**
     * @return Page<Activity>
     */
    public function activities(?int $limit = null, ?string $after = null, ?string $before = null): Page
    {
        Guard::range($limit, 1, BusinessAccount::MAX_PER_PAGE, 'page size');

        return new Page($this->activities, null, null, false);
    }

    /**
     * @return Page<CampaignSchedule>
     */
    public function schedules(?int $limit = null, ?string $after = null, ?string $before = null): Page
    {
        Guard::range($limit, 1, BusinessAccount::MAX_PER_PAGE, 'page size');

        return new Page($this->schedules, null, null, false);
    }

    public function scheduleCampaign(ScheduledCampaign $campaign): string
    {
        $id = 'fake-schedule-'.(count($this->schedules) + 1);
        $this->schedules[] = new CampaignSchedule($id, $campaign->name, $campaign->description, $campaign->deliveryTime, CampaignScheduleStatus::Scheduled->value);

        return $id;
    }

    public function withActivities(Activity ...$activities): self
    {
        $this->activities = array_values($activities);

        return $this;
    }
}
