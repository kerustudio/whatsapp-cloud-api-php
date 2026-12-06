<?php

declare(strict_types=1);

namespace KeruStudio\WhatsAppCloudApi\Templates\Definition;

use KeruStudio\WhatsAppCloudApi\Exceptions\InvalidRequest;
use KeruStudio\WhatsAppCloudApi\MarketingMessages\CreativeFeatures;
use KeruStudio\WhatsAppCloudApi\MarketingMessages\MaxPrice;
use KeruStudio\WhatsAppCloudApi\Templates\Definition\Concerns\BuildsComponents;
use KeruStudio\WhatsAppCloudApi\Templates\ParameterFormat;
use KeruStudio\WhatsAppCloudApi\Templates\TemplateCategory;

/**
 * Changes to an existing template. Components replace all of the template's components,
 * never single ones. Only approved, rejected and paused templates can be edited, and an
 * approved template's category cannot change.
 */
final class TemplateUpdate
{
    use BuildsComponents;

    public const MAX_TIME_TO_LIVE = 2592000;

    private ?TemplateCategory $category = null;

    private ?int $timeToLive = null;

    private ?bool $linkTracking = null;

    private ?CreativeFeatures $creativeFeatures = null;

    /** @var array{bid_amount: int|null, bid_strategy: string|null, bid_country_multiplier_overrides?: mixed}|null */
    private ?array $optimization = null;

    public static function make(): self
    {
        return new self;
    }

    public function category(TemplateCategory $category): self
    {
        if ($category === TemplateCategory::FreeService) {
            throw InvalidRequest::invalid('template category', 'FREE_SERVICE is assigned by Meta and cannot be chosen');
        }

        $copy = clone $this;
        $copy->category = $category;

        return $copy;
    }

    /**
     * The new time-to-live. Its range depends on the template's category, which Meta checks.
     */
    public function timeToLive(int $seconds): self
    {
        if ($seconds !== -1 && ($seconds < 30 || $seconds > self::MAX_TIME_TO_LIVE)) {
            throw InvalidRequest::invalid('time-to-live', 'must be between 30 and '.self::MAX_TIME_TO_LIVE." seconds, or -1, not {$seconds}");
        }

        $copy = clone $this;
        $copy->timeToLive = $seconds;

        return $copy;
    }

    /**
     * Turns button click tracking on or off. Meta asks for the template's current category
     * with it, and a different category sends the template back to review.
     *
     * @see https://developers.facebook.com/documentation/business-messaging/whatsapp/analytics#disabling-button-click-analytics
     */
    public function linkTracking(bool $tracked): self
    {
        $copy = clone $this;
        $copy->linkTracking = $tracked;

        return $copy;
    }

    /**
     * @see https://developers.facebook.com/documentation/business-messaging/whatsapp/marketing-messages/send-marketing-messages#configure-automatic-creative-optimizations-template-level
     */
    public function creativeFeatures(CreativeFeatures $features): self
    {
        $copy = clone $this;
        $copy->creativeFeatures = $features;

        return $copy;
    }

    /**
     * Sets or changes the max price. The new price takes up to an hour to apply. Switching
     * pricing modes needs the account enrolled in max price, and a template not made for
     * campaigns.
     *
     * @see https://developers.facebook.com/documentation/business-messaging/whatsapp/marketing-messages/pricing#update-max-price-for-templates
     */
    public function maxPrice(MaxPrice $price): self
    {
        $copy = clone $this;
        $copy->optimization = $price->toArray();

        return $copy;
    }

    /**
     * Removes the max price and its country multipliers, so the template is charged the
     * published rate.
     *
     * @see https://developers.facebook.com/documentation/business-messaging/whatsapp/marketing-messages/pricing#remove-a-max-price-and-return-to-rate-card-pricing
     */
    public function rateCardPricing(): self
    {
        $copy = clone $this;
        $copy->optimization = ['bid_amount' => null, 'bid_strategy' => null];

        return $copy;
    }

    /**
     * @return array<string, mixed>
     */
    public function toArray(): array
    {
        $body = [];
        $components = $this->componentSet();

        if ($this->category instanceof TemplateCategory) {
            $body['category'] = $this->category->value;
        }

        if ($components instanceof ComponentSet) {
            if ($components->parameterFormat instanceof ParameterFormat) {
                $body['parameter_format'] = $components->parameterFormat->value;
            }

            $body['components'] = $components->toArray();
        }

        if ($this->timeToLive !== null) {
            $body['message_send_ttl_seconds'] = $this->timeToLive;
        }

        if ($this->linkTracking !== null) {
            if (! $this->category instanceof TemplateCategory) {
                throw InvalidRequest::invalid('link tracking change', "needs the template's current category");
            }

            $body['cta_url_link_tracking_opted_out'] = ! $this->linkTracking;
        }

        if ($this->creativeFeatures instanceof CreativeFeatures) {
            $body['degrees_of_freedom_spec'] = $this->creativeFeatures->toArray();
        }

        if ($this->optimization !== null) {
            $body['optimization_spec'] = $this->optimization;
        }

        if ($body === []) {
            throw InvalidRequest::invalid('template update', 'changes nothing');
        }

        return $body;
    }
}
