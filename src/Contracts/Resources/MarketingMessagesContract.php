<?php

declare(strict_types=1);

namespace KeruStudio\WhatsAppCloudApi\Contracts\Resources;

use KeruStudio\WhatsAppCloudApi\MarketingMessages\CreativeFeatures;
use KeruStudio\WhatsAppCloudApi\MarketingMessages\ProductPolicy;
use KeruStudio\WhatsAppCloudApi\MarketingMessages\ReachWindow;
use KeruStudio\WhatsAppCloudApi\Messages\Template;
use KeruStudio\WhatsAppCloudApi\Responses\MarketingMessages\MarketingSettings;
use KeruStudio\WhatsAppCloudApi\Responses\MarketingMessages\ReachEstimate;
use KeruStudio\WhatsAppCloudApi\Responses\Messages\SendResponse;

interface MarketingMessagesContract
{
    public function send(Template $message, ?ProductPolicy $policy = null, ?bool $activitySharing = null, ?float $bidMultiplier = null): SendResponse;

    public function settings(): MarketingSettings;

    public function disableOnCloudApi(): void;

    public function enableOnCloudApi(): void;

    public function updateCreativeFeatures(CreativeFeatures $features): void;

    /**
     * @param  list<string>  $countries
     */
    public function estimateReach(array $countries, ReachWindow $window = ReachWindow::Week): ReachEstimate;
}
