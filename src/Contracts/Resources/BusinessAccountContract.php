<?php

declare(strict_types=1);

namespace KeruStudio\WhatsAppCloudApi\Contracts\Resources;

use KeruStudio\WhatsAppCloudApi\BusinessAccounts\ScheduledCampaign;
use KeruStudio\WhatsAppCloudApi\Responses\BusinessAccounts\Activity;
use KeruStudio\WhatsAppCloudApi\Responses\BusinessAccounts\BusinessAccountInfo;
use KeruStudio\WhatsAppCloudApi\Responses\BusinessAccounts\CampaignSchedule;
use KeruStudio\WhatsAppCloudApi\Responses\Page;

interface BusinessAccountContract
{
    public function retrieve(): BusinessAccountInfo;

    public function update(?string $name = null, ?string $timezoneId = null): void;

    public function subscriptions(): WebhookSubscriptionsContract;

    /**
     * @return Page<Activity>
     */
    public function activities(?int $limit = null, ?string $after = null, ?string $before = null): Page;

    /**
     * @return Page<CampaignSchedule>
     */
    public function schedules(?int $limit = null, ?string $after = null, ?string $before = null): Page;

    public function scheduleCampaign(ScheduledCampaign $campaign): string;
}
